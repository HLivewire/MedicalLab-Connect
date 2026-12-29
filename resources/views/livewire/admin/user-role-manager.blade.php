<div>
    <div class="ph rise">
        <div>
            <h2>Users, Roles &amp; Permissions</h2>
            <p>Manage registered platform accounts and configure Role-Based Access Control (RBAC) permissions.</p>
        </div>
    </div>

    <div class="clc-tabs">
        <button wire:click="$set('tab', 'users')" class="clc-tab {{ $tab === 'users' ? 'on' : '' }}">Registered Users</button>
        <button wire:click="$set('tab', 'roles')" class="clc-tab {{ $tab === 'roles' ? 'on' : '' }}">Roles &amp; Permissions Matrix</button>
    </div>

    @if($tab === 'users')
        <div class="card rise">
            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search name or email..." style="height:36px;border-radius:8px;border:1px solid var(--bd);background:var(--card);padding:0 12px;min-width:240px">
                <select wire:model.live="roleFilter" style="height:36px;border-radius:8px;border:1px solid var(--bd);background:var(--card);padding:0 10px">
                    <option value="">All Roles</option>
                    @foreach(\App\Enums\UserRole::cases() as $r)<option value="{{ $r->value }}">{{ $r->label() }}</option>@endforeach
                </select>
            </div>
            <div class="tw">
                <table>
                    <thead><tr><th>User</th><th>Role</th><th>Status</th><th>Last Login</th><th style="text-align:right">Actions</th></tr></thead>
                    <tbody>
                        @foreach($users as $user)
                            <tr>
                                <td><div class="t">{{ $user->name }}</div><div class="s">{{ $user->email }} · {{ $user->phone }}</div></td>
                                <td>
                                    @if($user->id === auth()->id())
                                        <span class="bdg en">{{ $user->role->label() }}</span>
                                    @else
                                        <select wire:change="changeUserRole({{ $user->id }}, $event.target.value)" style="height:30px;border-radius:6px;border:1px solid var(--bd);background:var(--card);padding:0 8px;font-size:12px">
                                            @foreach(\App\Enums\UserRole::cases() as $r)
                                                <option value="{{ $r->value }}" @selected($user->role === $r)>{{ $r->label() }}</option>
                                            @endforeach
                                        </select>
                                    @endif
                                </td>
                                <td><span class="bdg {{ $user->status->badgeClass() }}">{{ $user->status->label() }}</span></td>
                                <td>{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                                <td style="text-align:right">
                                    @if($user->id !== auth()->id())
                                        <div class="act" style="justify-content:flex-end">
                                            <x-button size="sm"
                                                      :variant="$user->status === \App\Enums\AccountStatus::Suspended ? 'primary' : 'soft'"
                                                      wire:click="toggleAccountStatus({{ $user->id }})"
                                                      target="toggleAccountStatus({{ $user->id }})">
                                                {{ $user->status === \App\Enums\AccountStatus::Suspended ? 'Reactivate' : 'Suspend' }}
                                            </x-button>
                                            <button type="button"
                                                    @click="clcConfirm($wire, 'deleteUser', [{{ $user->id }}], { title: 'Delete user account?', text: 'Are you sure you want to delete {{ addslashes($user->name) }}?', confirmText: 'Yes, delete' })"
                                                    class="btn sm dng">
                                                Delete
                                            </button>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div style="margin-top:14px">{{ $users->links() }}</div>
        </div>
    @else
        <div class="card rise">
            <h4 style="margin-bottom:12px">Role Permissions Matrix</h4>
            <div class="tw">
                <table>
                    <thead>
                        <tr>
                            <th>Permission</th>
                            @foreach($roles as $role)
                                <th style="text-align:center">{{ ucfirst($role->name) }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($permissions as $perm)
                            <tr>
                                <td><b>{{ $perm->name }}</b></td>
                                @foreach($roles as $role)
                                    <td style="text-align:center">
                                        <input type="checkbox"
                                               @checked($role->hasPermissionTo($perm->name))
                                               @disabled($role->name === 'admin')
                                               @if($role->name !== 'admin') wire:click="toggleRolePermission({{ $role->id }}, '{{ $perm->name }}')" @endif
                                               title="{{ $role->name === 'admin' ? 'Core admin permissions are protected' : 'Toggle permission' }}">
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
