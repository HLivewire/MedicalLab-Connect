<?php

namespace App\Livewire\Admin;

use App\Enums\UserRole;
use App\Models\LoginAttempt;
use App\Models\User;
use App\Services\LoginThrottleService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.dashboard')]
#[Title('Security & Sessions Monitor')]
class SecurityMonitor extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $tab = 'attempts';

    public string $search = '';

    public string $outcomeFilter = '';

    public function updatedSearch(): void
    {
        $this->resetPage('attemptPage');
        $this->resetPage('sessionPage');
    }

    public function updatedOutcomeFilter(): void
    {
        $this->resetPage('attemptPage');
    }

    public function updatedTab(): void
    {
        $this->resetPage('attemptPage');
        $this->resetPage('sessionPage');
    }

    public function clearLockout(string $email, string $ip, LoginThrottleService $throttle): void
    {
        $key = $throttle->throttleKey($email, $ip);
        RateLimiter::clear($key);

        activity('security')
            ->causedBy(auth()->user())
            ->withProperties(['email' => $email, 'ip' => $ip])
            ->log("Cleared login lockout for {$email} ({$ip})");

        Cache::forget('admin_nav_badges');
        $this->dispatch('notify', message: "Login lockout cleared for {$email} ({$ip}).");
    }

    public function revokeSession(string $sessionId): void
    {
        $currentId = request()->hasSession() ? request()->session()->getId() : null;
        if ($currentId !== null && $sessionId === $currentId) {
            $this->dispatch('notify', type: 'error', message: 'You cannot revoke your own active administrator session.');

            return;
        }

        $row = DB::table('sessions')->where('id', $sessionId)->first();
        if (! $row) {
            $this->dispatch('notify', type: 'error', message: 'Session already expired or ended.');

            return;
        }

        DB::table('sessions')->where('id', $sessionId)->delete();

        activity('security')
            ->causedBy(auth()->user())
            ->withProperties(['revoked_session_id' => $sessionId, 'target_user_id' => $row->user_id, 'ip' => $row->ip_address])
            ->log('Force-logged out an active user session');

        $this->dispatch('notify', message: 'User session terminated successfully.');
    }

    public function revokeAllUserSessions(int $userId): void
    {
        if ($userId === auth()->id()) {
            $this->dispatch('notify', type: 'error', message: 'Use Sign Out to end your own administrator session.');

            return;
        }

        $count = DB::table('sessions')->where('user_id', $userId)->delete();
        $target = User::select(['id', 'name', 'email'])->find($userId);

        activity('security')
            ->causedBy(auth()->user())
            ->withProperties(['target_user_id' => $userId, 'sessions_revoked' => $count])
            ->log('Force-logged out all active sessions for '.($target?->email ?? "user #{$userId}"));

        $this->dispatch('notify', message: "Terminated {$count} active session(s) for ".($target?->name ?? 'user').'.');
    }

    public function render(LoginThrottleService $throttle): View
    {
        $since = now()->subDay();
        $term = trim($this->search);

        $agg = LoginAttempt::query()
            ->where('attempted_at', '>=', $since)
            ->selectRaw('SUM(CASE WHEN successful = 0 THEN 1 ELSE 0 END) as failed_24h')
            ->selectRaw('SUM(CASE WHEN locked_out = 1 THEN 1 ELSE 0 END) as lockouts_24h')
            ->selectRaw('SUM(CASE WHEN successful = 1 THEN 1 ELSE 0 END) as success_24h')
            ->first();

        $activeSessionCount = DB::table('sessions')->whereNotNull('user_id')->count();

        $stats = [
            'failed_24h' => (int) ($agg->failed_24h ?? 0),
            'lockouts_24h' => (int) ($agg->lockouts_24h ?? 0),
            'success_24h' => (int) ($agg->success_24h ?? 0),
            'active_sessions' => $activeSessionCount,
        ];

        $attempts = LoginAttempt::query()
            ->when($this->outcomeFilter === 'locked', fn ($q) => $q->where('locked_out', true))
            ->when($this->outcomeFilter === 'failed', fn ($q) => $q->where('successful', false))
            ->when($this->outcomeFilter === 'success', fn ($q) => $q->where('successful', true))
            ->when($term !== '', function ($q) use ($term): void {
                $q->where(function ($sub) use ($term): void {
                    $sub->where('email', 'like', '%'.$term.'%')
                        ->orWhere('ip_address', 'like', '%'.$term.'%');
                });
            })
            ->latest('attempted_at')
            ->paginate(15, ['*'], 'attemptPage');

        $lockStatus = [];
        foreach ($attempts as $a) {
            $pairKey = $a->email.'|'.$a->ip_address;
            if (! array_key_exists($pairKey, $lockStatus)) {
                $isLocked = $throttle->tooManyAttempts($a->email, $a->ip_address);
                $lockStatus[$pairKey] = [
                    'locked' => $isLocked,
                    'seconds' => $isLocked ? $throttle->availableIn($a->email, $a->ip_address) : 0,
                ];
            }
        }

        $currentSessionId = request()->hasSession() ? request()->session()->getId() : null;

        $sessions = DB::table('sessions')
            ->join('users', 'sessions.user_id', '=', 'users.id')
            ->select([
                'sessions.id',
                'sessions.user_id',
                'sessions.ip_address',
                'sessions.user_agent',
                'sessions.last_activity',
                'users.name as user_name',
                'users.email as user_email',
                'users.role as user_role',
            ])
            ->when($term !== '', function ($q) use ($term): void {
                $q->where(function ($sub) use ($term): void {
                    $sub->where('users.name', 'like', '%'.$term.'%')
                        ->orWhere('users.email', 'like', '%'.$term.'%')
                        ->orWhere('sessions.ip_address', 'like', '%'.$term.'%');
                });
            })
            ->orderByDesc('sessions.last_activity')
            ->paginate(15, ['*'], 'sessionPage');

        $sessions->getCollection()->transform(function (object $row) use ($currentSessionId): object {
            $roleEnum = UserRole::tryFrom((string) $row->user_role);
            $row->role_label = $roleEnum?->label() ?? ucfirst((string) $row->user_role);
            $row->last_seen = Carbon::createFromTimestamp((int) $row->last_activity)->diffForHumans();
            $row->is_current = $currentSessionId !== null && $row->id === $currentSessionId;

            return $row;
        });

        return view('livewire.admin.security-monitor', compact('stats', 'attempts', 'lockStatus', 'sessions'));
    }
}
