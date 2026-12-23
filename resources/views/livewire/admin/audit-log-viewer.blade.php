<div>
    <div class="ph rise">
        <div>
            <h2>Platform Audit Logs</h2>
            <p>Immutable security &amp; compliance trail of logins, verifications, job approvals, role changes, and private document access.</p>
        </div>
        <div class="sp"></div>
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Filter by actor, action, or model..." style="height:36px;border-radius:8px;border:1px solid var(--bd);background:var(--card);padding:0 12px;min-width:260px">
    </div>

    <div class="card rise">
        <div class="tw">
            <table>
                <thead><tr><th>Timestamp</th><th>Actor</th><th>Action / Event</th><th>Subject</th><th>Details</th></tr></thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td>{{ $log->created_at?->format('d M Y H:i') }}</td>
                            <td><div class="t">{{ $log->causer?->name ?? 'System' }}</div><div class="s">{{ $log->causer?->email ?? '' }}</div></td>
                            <td><span class="bdg en">{{ $log->description }}</span></td>
                            <td>{{ $log->subject_type ? class_basename($log->subject_type).' #'.$log->subject_id : '—' }}</td>
                            <td><div class="s">{{ \Illuminate\Support\Str::limit(json_encode($log->properties), 90) }}</div></td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty">No audit logs matched your query.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:14px">{{ $logs->links() }}</div>
    </div>
</div>
