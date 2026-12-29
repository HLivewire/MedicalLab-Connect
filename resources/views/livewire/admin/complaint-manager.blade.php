<div>
    <div class="ph rise">
        <div>
            <h2>Complaints &amp; Support Desk</h2>
            <p>Investigate, resolve, and document user inquiries, institutional disputes, and moderation reports.</p>
        </div>
        <div class="sp"></div>
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search title, reporter, or email..." style="height:36px;border-radius:8px;border:1px solid var(--bd);background:var(--card);padding:0 12px;min-width:220px">
        <select wire:model.live="statusFilter" style="height:36px;border-radius:8px;border:1px solid var(--bd);background:var(--card);padding:0 10px">
            <option value="">All Statuses</option>
            @foreach(\App\Enums\ComplaintStatus::cases() as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
        </select>
    </div>

    <div class="card rise">
        <div class="tw">
            <table>
                <thead><tr><th>Complaint</th><th>Reporter</th><th>Category</th><th>Status</th><th>Submitted</th><th style="text-align:right">Action</th></tr></thead>
                <tbody>
                    @forelse($complaints as $c)
                        <tr>
                            <td>
                                <div class="t">{{ $c->title }}</div>
                                <div class="s">{{ \Illuminate\Support\Str::limit($c->description, 90) }}</div>
                                @if($c->resolution_notes)<div class="s" style="color:var(--grn)">Resolution: {{ $c->resolution_notes }}</div>@endif
                            </td>
                            <td>
                                <div class="t">{{ $c->reporter?->name ?? $c->reporter_name ?? 'Guest' }}</div>
                                <div class="s">{{ $c->reporter?->email ?? $c->reporter_email }}</div>
                            </td>
                            <td><span class="bdg en">{{ $c->category }}</span></td>
                            <td><span class="bdg {{ $c->status->badgeClass() }}">{{ $c->status->label() }}</span></td>
                            <td>{{ $c->created_at?->format('d M Y') }}</td>
                            <td style="text-align:right">
                                <div class="act" style="justify-content:flex-end">
                                    <button type="button" wire:click="openModal({{ $c->id }})" class="btn sm">Handle</button>
                                    <button type="button"
                                            @click="clcConfirm($wire, 'deleteComplaint', [{{ $c->id }}], { title: 'Delete complaint?', text: 'This complaint record will be permanently removed.', confirmText: 'Yes, delete' })"
                                            class="btn sm dng">
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty">No complaints submitted.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:14px">{{ $complaints->links() }}</div>
    </div>

    @if($selectedId)
        <div class="modal-backdrop-lw">
            <div class="modal-box-lw">
                <h4 style="margin-bottom:12px">Update Complaint Resolution</h4>
                <form wire:submit="saveResolution">
                    <div class="fld">
                        <label>Status</label>
                        <select wire:model="status" required>
                            @foreach(\App\Enums\ComplaintStatus::cases() as $s)
                                <option value="{{ $s->value }}">{{ $s->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="fld">
                        <label>Resolution Notes</label>
                        <textarea wire:model="resolution_notes" rows="4" placeholder="Record actions taken or response sent..."></textarea>
                    </div>
                    <div style="display:flex;gap:10px;justify-content:flex-end">
                        <button type="button" wire:click="$set('selectedId', null)" class="btn sec">Cancel</button>
                        <x-button type="submit" target="saveResolution">Save Resolution</x-button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
