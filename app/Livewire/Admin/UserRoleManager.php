<?php

namespace App\Livewire\Admin;

use App\Enums\AccountStatus;
use App\Enums\AvailabilityStatus;
use App\Enums\InstitutionType;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\Institution;
use App\Models\ProfessionalProfile;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

#[Layout('layouts.dashboard')]
#[Title('Users, Roles & Permissions')]
class UserRoleManager extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $tab = 'users';

    public string $search = '';

    public string $roleFilter = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRoleFilter(): void
    {
        $this->resetPage();
    }

    public function updatedTab(): void
    {
        $this->resetPage();
    }

    public function toggleAccountStatus(int $userId): void
    {
        $user = User::with(['professionalProfile', 'institution'])->findOrFail($userId);
        if ($user->id === auth()->id()) {
            $this->dispatch('notify', type: 'error', message: 'You cannot suspend your own administrator account.');

            return;
        }

        if ($user->status === AccountStatus::Suspended) {
            // Never bypass document approval when reactivating an unverified user
            $hasApprovedDocs = $user->isAdmin()
                || ($user->isProfessional() && (bool) $user->professionalProfile?->is_verified)
                || ($user->isEmployer() && $user->institution?->verification_status === VerificationStatus::Verified);

            $next = $hasApprovedDocs ? AccountStatus::Active : AccountStatus::Pending;
        } else {
            $next = AccountStatus::Suspended;
        }

        $user->update(['status' => $next]);
        Cache::forget('admin_nav_badges');
        Cache::forget('home_public_stats');

        $this->dispatch('notify', message: "Account status updated to {$next->label()}.");
    }

    public function deleteUser(int $userId): void
    {
        $user = User::findOrFail($userId);
        if ($user->id === auth()->id()) {
            $this->dispatch('notify', type: 'error', message: 'You cannot delete your own administrator account.');

            return;
        }

        $user->delete();
        Cache::forget('admin_nav_badges');
        Cache::forget('home_public_stats');
        $this->dispatch('notify', message: "User account '{$user->name}' deleted.");
    }

    public function changeUserRole(int $userId, string $roleValue): void
    {
        $user = User::with(['professionalProfile', 'institution'])->findOrFail($userId);
        if ($user->id === auth()->id()) {
            return;
        }

        $role = UserRole::from($roleValue);

        DB::transaction(function () use ($user, $role): void {
            $user->update(['role' => $role]);
            $user->syncRoles([$role->value]);

            // Auto-provision role profile so the user's dashboard never crashes with 404
            if ($role === UserRole::Professional && ! $user->professionalProfile) {
                ProfessionalProfile::create([
                    'user_id' => $user->id,
                    'slug' => Str::slug($user->name).'-'.Str::lower(Str::random(5)),
                    'gender' => 'male',
                    'availability_status' => AvailabilityStatus::Available,
                    'is_public' => true,
                    'is_verified' => false,
                ]);
            } elseif ($role === UserRole::Employer && ! $user->institution) {
                Institution::create([
                    'user_id' => $user->id,
                    'name' => $user->name.' Laboratory',
                    'slug' => Str::slug($user->name.'-lab').'-'.Str::lower(Str::random(5)),
                    'institution_type' => InstitutionType::PrivateLaboratory,
                    'contact_email' => $user->email,
                    'contact_phone' => $user->phone,
                    'verification_status' => VerificationStatus::Pending,
                ]);
            }
        });

        Cache::forget('admin_nav_badges');
        Cache::forget('home_public_stats');

        $this->dispatch('notify', message: "User role changed to {$role->label()}.");
    }

    public function toggleRolePermission(int $roleId, string $permissionName): void
    {
        $role = Role::findOrFail($roleId);
        if ($role->name === 'admin') {
            $this->dispatch('notify', type: 'error', message: 'Core administrator permissions are protected to prevent accidental lockout.');

            return;
        }

        if ($role->hasPermissionTo($permissionName)) {
            $role->revokePermissionTo($permissionName);
        } else {
            $role->givePermissionTo($permissionName);
        }

        $this->dispatch('notify', message: "Updated permission '{$permissionName}' on role '{$role->name}'.");
    }

    public function render(): View
    {
        $term = trim($this->search);

        $users = User::query()
            ->when($term !== '', function ($q) use ($term): void {
                $q->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', '%'.$term.'%')
                        ->orWhere('email', 'like', '%'.$term.'%')
                        ->orWhere('phone', 'like', '%'.$term.'%');
                });
            })
            ->when($this->roleFilter !== '', fn ($q) => $q->where('role', $this->roleFilter))
            ->latest()
            ->paginate(12);

        $roles = Role::with('permissions')->orderBy('name')->get();
        $permissions = Permission::orderBy('name')->get();

        return view('livewire.admin.user-role-manager', compact('users', 'roles', 'permissions'));
    }
}
