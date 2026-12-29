<div>
    <div class="ph rise">
        <div>
            <h2>Hospitals &amp; Private Laboratories Verification</h2>
            <p>Review TIN numbers, operating licence periods, and facility documents to approve healthcare institutions.</p>
        </div>
        <div class="sp"></div>
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search name, TIN, or email..." style="height:36px;border-radius:8px;border:1px solid var(--bd);background:var(--card);padding:0 12px;min-width:220px">
        <select wire:model.live="statusFilter" style="height:36px;border-radius:8px;border:1px solid var(--bd);background:var(--card);padding:0 10px">
            <option value="">All Statuses</option>
            @foreach(\App\Enums\VerificationStatus::cases() as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
        </select>
    </div>

    <div class="card rise">
        <div class="tw">
            <table>
                <thead>
                    <tr>
                        <th>Institution &amp; TIN</th>
                        <th>Type &amp; Licence Period</th>
                        <th>Supporting Docs</th>
                        <th>Status</th>
                        <th style="text-align:right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($institutions as $inst)
                        <tr>
                            <td>
                                <div class="t">{{ $inst->name }}</div>
                                <div class="s">
                                    TIN: <strong>{{ $inst->tin_number ?: 'N/A' }}</strong>
                                    @if($inst->registration_number) · Reg: {{ $inst->registration_number }} @endif
                                </div>
                                <div class="s">{{ $inst->contact_email }}</div>
                                @if($inst->rejection_reason)<div class="s" style="color:var(--red)">Note: {{ $inst->rejection_reason }}</div>@endif
                            </td>
                            <td>
                                <div class="t">{{ $inst->institution_type->label() }}</div>
                                <div class="s">{{ $inst->region?->name ?? 'Tanzania' }}</div>
                                @if($inst->license_start_date || $inst->license_expiry_date)
                                    <div class="s" style="color:var(--pri);font-weight:600;">
                                        Licence: {{ $inst->license_start_date?->format('d M Y') ?? '—' }} → {{ $inst->license_expiry_date?->format('d M Y') ?? '—' }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                @forelse($inst->documents as $doc)
                                    <div style="display:flex;align-items:center;gap:6px;margin-bottom:4px;">
                                        <button type="button" wire:click="previewDocument({{ $doc->id }})" class="btn sm sec" style="height:25px;padding:0 9px;font-size:11px;">Preview</button>
                                        <a href="{{ route('documents.institution.download', $doc) }}" class="s" style="text-decoration:underline;">{{ \Illuminate\Support\Str::limit($doc->title, 24) }}</a>
                                    </div>
                                @empty
                                    <span class="s">None uploaded</span>
                                @endforelse
                            </td>
                            <td><span class="bdg {{ $inst->verification_status->badgeClass() }}">{{ $inst->verification_status->label() }}</span></td>
                            <td style="text-align:right">
                                <div class="act" style="justify-content:flex-end">
                                    <x-button size="sm" wire:click="approve({{ $inst->id }})" target="approve({{ $inst->id }})">Verify</x-button>
                                    <button type="button" wire:click="startReject({{ $inst->id }})" class="btn sm dng">Reject</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty">No institutions found.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:14px">{{ $institutions->links() }}</div>
    </div>

    @if($rejectingId)
        <div class="modal-backdrop-lw">
            <div class="modal-box-lw">
                <h4 style="margin-bottom:12px">Reject Institution Verification</h4>
                <form wire:submit="reject">
                    <div class="fld">
                        <label>Reason for Rejection</label>
                        <textarea wire:model="rejectionReason" rows="3" required></textarea>
                        @error('rejectionReason')<span class="err-msg">{{ $message }}</span>@enderror
                    </div>
                    <div style="display:flex;gap:10px;justify-content:flex-end">
                        <button type="button" wire:click="$set('rejectingId', null)" class="btn sec">Cancel</button>
                        <x-button type="submit" target="reject" variant="danger">Confirm Rejection</x-button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <x-document-preview-modal
        :url="$previewUrl"
        :download-url="$previewDownloadUrl"
        :title="$previewTitle"
        :is-image="$previewIsImage"
    />
</div>
