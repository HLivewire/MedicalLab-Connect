<div>
    <div class="ph rise">
        <div>
            <h2>Notifications</h2>
            <p>Account verification updates, job application milestones, and licence expiry alerts.</p>
        </div>
        <div class="sp"></div>
        <button wire:click="markAllRead" class="btn sm sec">Mark All Read</button>
    </div>

    <div class="card rise">
        <div class="tw">
            <table>
                <thead>
                    <tr>
                        <th>Notification</th>
                        <th>Details</th>
                        <th>Received</th>
                        <th style="text-align:right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($notifications as $n)
                        <tr style="{{ is_null($n->read_at) ? 'background:rgba(56,116,255,.045)' : '' }}">
                            <td>
                                <div class="t">{{ $n->data['title'] ?? 'Notification' }}</div>
                                @if(is_null($n->read_at))
                                    <span class="bdg en">Unread</span>
                                @endif
                            </td>
                            <td>{{ $n->data['message'] ?? '' }}</td>
                            <td>{{ $n->created_at?->diffForHumans() }}</td>
                            <td style="text-align:right">
                                <div class="act" style="justify-content:flex-end">
                                    @if(!empty($n->data['url']))
                                        <a href="{{ $n->data['url'] }}" class="btn sm soft">Open</a>
                                    @endif
                                    @if(is_null($n->read_at))
                                        <button wire:click="markRead('{{ $n->id }}')" class="btn sm sec">Mark Read</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><div class="empty">No notifications yet.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:14px">{{ $notifications->links() }}</div>
    </div>
</div>
