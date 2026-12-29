<div>
    <div class="ph rise">
        <div>
            <h2>Security &amp; Active Sessions Monitor</h2>
            <p>Track login attempts, clear temporary 15-minute brute-force lockouts, and terminate active user sessions.</p>
        </div>
        <div class="sp"></div>
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search email, user, or IP..." style="height:36px;border-radius:8px;border:1px solid var(--bd);background:var(--card);padding:0 12px;min-width:220px">
        @if($tab === 'attempts')
            <select wire:model.live="outcomeFilter" style="height:36px;border-radius:8px;border:1px solid var(--bd);background:var(--card);padding:0 10px">
                <option value="">All Outcomes</option>
                <option value="locked">Locked Out Only</option>
                <option value="failed">Failed Attempts</option>
                <option value="success">Successful Logins</option>
            </select>
        @endif
    </div>

    <!-- Security Summary Chips -->
    <div class="chips rise" style="margin:0 0 20px">
        <div class="chip2">
            <div class="bl" style="background:var(--red-bg, #FEECEC);color:var(--red)">{!! \App\Support\DashboardIcons::svg('shield') !!}</div>
            <div><b>{{ number_format($stats['lockouts_24h']) }}</b><span>Lockouts (24h)</span></div>
        </div>
        <div class="chip2">
            <div class="bl" style="background:var(--org-bg);color:var(--org)">{!! \App\Support\DashboardIcons::svg('flag') !!}</div>
            <div><b>{{ number_format($stats['failed_24h']) }}</b><span>Failed Logins (24h)</span></div>
        </div>
        <div class="chip2">
            <div class="bl" style="background:var(--grn-bg);color:var(--grn)">{!! \App\Support\DashboardIcons::svg('check') !!}</div>
            <div><b>{{ number_format($stats['success_24h']) }}</b><span>Successful Logins (24h)</span></div>
        </div>
        <div class="chip2">
            <div class="bl" style="background:var(--pri-soft);color:var(--pri)">{!! \App\Support\DashboardIcons::svg('users') !!}</div>
            <div><b>{{ number_format($stats['active_sessions']) }}</b><span>Active Sessions</span></div>
        </div>
    </div>

    <div class="clc-tabs">
        <button type="button" wire:click="$set('tab', 'attempts')" class="clc-tab {{ $tab === 'attempts' ? 'on' : '' }}">Login Attempts &amp; Lockouts</button>
        <button type="button" wire:click="$set('tab', 'sessions')" class="clc-tab {{ $tab === 'sessions' ? 'on' : '' }}">Active User Sessions ({{ $stats['active_sessions'] }})</button>
    </div>

    @if($tab === 'attempts')
        <div class="card rise">
            <div class="tw">
                <table>
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>Email Address</th>
                            <th>IP &amp; Client</th>
                            <th>Outcome</th>
                            <th>Live Throttle State</th>
                            <th style="text-align:right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($attempts as $a)
                            @php
                                $pairKey = $a->email.'|'.$a->ip_address;
                                $lock = $lockStatus[$pairKey] ?? ['locked' => false, 'seconds' => 0];
                                $mins = intdiv($lock['seconds'], 60);
                                $secs = $lock['seconds'] % 60;
                            @endphp
                            <tr>
                                <td>
                                    <div class="t">{{ $a->attempted_at?->format('d M Y H:i:s') }}</div>
                                    <div class="s">{{ $a->attempted_at?->diffForHumans() }}</div>
                                </td>
                                <td><div class="t">{{ $a->email }}</div></td>
                                <td>
                                    <div class="t">{{ $a->ip_address }}</div>
                                    <div class="s">{{ \Illuminate\Support\Str::limit($a->user_agent ?: 'Unknown client', 48) }}</div>
                                </td>
                                <td>
                                    @if($a->locked_out)
                                        <span class="bdg er">Locked Out</span>
                                    @elseif($a->successful)
                                        <span class="bdg ok">Success</span>
                                    @else
                                        <span class="bdg wr">Failed</span>
                                    @endif
                                </td>
                                <td>
                                    @if($lock['locked'])
                                        <span class="bdg er">Blocked · {{ $mins }}m {{ $secs }}s left</span>
                                    @else
                                        <span class="s">Clear</span>
                                    @endif
                                </td>
                                <td style="text-align:right">
                                    @if($lock['locked'])
                                        <x-button size="sm"
                                                  variant="soft"
                                                  wire:click="clearLockout('{{ addslashes($a->email) }}', '{{ addslashes($a->ip_address) }}')"
                                                  target="clearLockout">
                                            Clear Lockout
                                        </x-button>
                                    @else
                                        <span class="s">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><div class="empty">No login attempts recorded yet.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div style="margin-top:14px">{{ $attempts->links() }}</div>
        </div>
    @else
        <div class="card rise">
            <div class="tw">
                <table>
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Role</th>
                            <th>IP &amp; Browser</th>
                            <th>Last Activity</th>
                            <th style="text-align:right">Session Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sessions as $s)
                            <tr>
                                <td>
                                    <div class="t">
                                        {{ $s->user_name }}
                                        @if($s->is_current)<span class="bdg ok" style="margin-left:6px">Current</span>@endif
                                    </div>
                                    <div class="s">{{ $s->user_email }}</div>
                                </td>
                                <td><span class="bdg en">{{ $s->role_label }}</span></td>
                                <td>
                                    <div class="t">{{ $s->ip_address ?: 'Unknown' }}</div>
                                    <div class="s">{{ \Illuminate\Support\Str::limit($s->user_agent ?: 'Unknown browser', 54) }}</div>
                                </td>
                                <td>{{ $s->last_seen }}</td>
                                <td style="text-align:right">
                                    @if($s->is_current)
                                        <span class="s">Active admin session</span>
                                    @else
                                        <div class="act" style="justify-content:flex-end">
                                            <button type="button"
                                                    @click="clcConfirm($wire, 'revokeSession', ['{{ $s->id }}'], { title: 'Force logout this session?', text: 'The user will be signed out immediately on this device.', confirmText: 'Yes, force logout' })"
                                                    class="btn sm dng">
                                                Force Logout
                                            </button>
                                            <button type="button"
                                                    @click="clcConfirm($wire, 'revokeAllUserSessions', [{{ $s->user_id }}], { title: 'Sign out all devices?', text: 'All active sessions for {{ addslashes($s->user_name) }} will be terminated.', confirmText: 'Yes, sign out all' })"
                                                    class="btn sm soft">
                                                All Devices
                                            </button>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="empty">No active authenticated sessions right now.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div style="margin-top:14px">{{ $sessions->links() }}</div>
        </div>
    @endif
</div>
