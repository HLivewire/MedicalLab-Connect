<?php

namespace App\Livewire\Admin;

use App\Enums\AccountStatus;
use App\Enums\VerificationStatus;
use App\Models\Institution;
use App\Notifications\VerificationStatusNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.dashboard')]
#[Title('Institutions Verification')]
class InstitutionVerification extends Component
{
    use WithPagination;

    public string $statusFilter = '';

    public ?int $rejectingId = null;

    public string $rejectionReason = '';

    public function approve(int $id): void
    {
        $inst = Institution::with('user')->findOrFail($id);

        DB::transaction(function () use ($inst): void {
            $inst->update([
                'verification_status' => VerificationStatus::Verified,
                'verified_by' => auth()->id(),
                'verified_at' => now(),
                'rejection_reason' => null,
            ]);

            $inst->documents()->update([
                'verification_status' => VerificationStatus::Verified,
                'verified_by' => auth()->id(),
                'verified_at' => now(),
            ]);

            $inst->user?->update(['status' => AccountStatus::Active]);
        });

        Cache::forget('admin_nav_badges');
        Cache::forget('home_public_stats');

        if ($inst->user) {
            $inst->user->notify(new VerificationStatusNotification(
                'Institution Verified',
                "{$inst->name} has been verified on Clinical Lab Connect. You can now post laboratory vacancies.",
                route('employer.dashboard'),
                'ok'
            ));
        }

        $this->dispatch('notify', message: 'Institution verified successfully.');
    }

    public function startReject(int $id): void
    {
        $this->rejectingId = $id;
        $this->rejectionReason = '';
    }

    public function reject(): void
    {
        $this->validate(['rejectionReason' => ['required', 'string', 'min:5', 'max:500']]);

        $inst = Institution::with('user')->findOrFail($this->rejectingId);
        $inst->update([
            'verification_status' => VerificationStatus::Rejected,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'rejection_reason' => $this->rejectionReason,
        ]);

        if ($inst->user) {
            $inst->user->notify(new VerificationStatusNotification(
                'Institution Verification Rejected',
                "{$inst->name} verification was rejected. Reason: {$this->rejectionReason}",
                route('employer.institution'),
                'er'
            ));
        }

        $this->rejectingId = null;
        $this->rejectionReason = '';
        $this->dispatch('notify', message: 'Institution rejected and notified.');
    }

    public function render(): View
    {
        $institutions = Institution::query()
            ->with(['user', 'region', 'documents'])
            ->withCount('jobVacancies')
            ->when($this->statusFilter !== '', fn ($q) => $q->where('verification_status', $this->statusFilter))
            ->latest()
            ->paginate(12);

        return view('livewire.admin.institution-verification', compact('institutions'));
    }
}
