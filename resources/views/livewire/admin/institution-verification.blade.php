<div>
    <div class="ph rise">
        <div>
            <h2>Hospitals &amp; Private Laboratories Verification</h2>
            <p>Review supporting facility registrations and approve trusted healthcare institutions.</p>
        </div>
        <div class="sp"></div>
        <select wire:model.live="statusFilter" style="height:36px;border-radius:8px;border:1px solid var(--bd);background:var(--card);padding:0 10px">
            <option value="">All Statuses</option>
            @foreach(\App\Enums\VerificationStatus::cases() as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
        </select>
    </div>

    <div class="card rise">
        <div class="tw">
            <table>
                <thead><tr><th>Institution</th><th>Type &amp; Region</th><th>Supporting Docs</th><th>Status</th><th style="text-align:right">Actions</th></tr></thead>
                <tbody>
                    @forelse($institutions as $inst)
                        <tr>
                            <td>
                                <div class="t">{{ $inst->name }}</div>
                                <div class="s">Reg: {{ $inst->registration_number ?: 'N/A' }} · {{ $inst->contact_email }}</div>
                                @if($inst->rejection_reason)<div class="s" style="color:var(--red)">Note: {{ $inst->rejection_reason }}</div>@endif
                            </td>
                            <td>{{ $inst->institution_type->label() }}<div class="s">{{ $inst->region?->name ?? 'Tanzania' }}</div></td>
                            <td>
                                @forelse($inst->documents as $doc)
                                    <div class="s"><a href="{{ route('documents.institution.download', $doc) }}">📄 {{ $doc->title }}</a></div>
                                @empty
                                    <span class="s">None uploaded</span>
                                @endforelse
                            </td>
                            <td><span class="bdg {{ $inst->verification_status->badgeClass() }}">{{ $inst->verification_status->label() }}</span></td>
                            <td style="text-align:right">
                                <div class="act" style="justify-content:flex-end">
                                    <button wire:click="approve({{ $inst->id }})" class="btn sm">Verify</button>
                                    <button wire:click="startReject({{ $inst->id }})" class="btn sm dng">Reject</button>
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
</div>
