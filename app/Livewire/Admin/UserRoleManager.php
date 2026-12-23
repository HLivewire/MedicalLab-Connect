<?php

namespace App\Livewire\Admin;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\View\View;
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

    public string $tab = 'users';

    public string $search = '';

    public string $roleFilter = '';

    public function toggleAccountStatus(int $userId): void
    {
        $user = User::findOrFail($userId);
        if ($user->id === auth()->id()) {
            $this->dispatch('notify', type: 'error', message: 'You cannot suspend your own administrator account.');

            return;
        }

        $next = $user->status === AccountStatus::Suspended ? AccountStatus::Active : AccountStatus::Suspended;
        $user->update(['status' => $next]);
        $this->dispatch('notify', message: "Account status updated to {$next->label()}.");
    }

    public function changeUserRole(int $userId, string $roleValue): void
    {
        $user = User::findOrFail($userId);
        if ($user->id === auth()->id()) {
            return;
        }

        $role = UserRole::from($roleValue);
        $user->update(['role' => $role]);
        $user->syncRoles([$role->value]);

        $this->dispatch('notify', message: "User role changed to {$role->label()}.");
    }

    public function toggleRolePermission(int $roleId, string $permissionName): void
    {
        $role = Role::findOrFail($roleId);
        if ($role->hasPermissionTo($permissionName)) {
            $role->revokePermissionTo($permissionName);
        } else {
            $role->givePermissionTo($permissionName);
        }

        $this->dispatch('notify', message: "Updated permission '{$permissionName}' on role '{$role->name}'.");
    }

    public function render(): View
    {
        $users = User::query()
            ->when($this->search !== '', function ($q): void {
                $q->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('email', 'like', '%'.$this->search.'%');
            })
            ->when($this->roleFilter !== '', fn ($q) => $q->where('role', $this->roleFilter))
            ->latest()
            ->paginate(12);

        $roles = Role::with('permissions')->orderBy('name')->get();
        $permissions = Permission::orderBy('name')->get();

        return view('livewire.admin.user-role-manager', compact('users', 'roles', 'permissions'));
    }
}
