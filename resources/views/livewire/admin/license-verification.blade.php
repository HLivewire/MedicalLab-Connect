<div>
    <div class="ph rise">
        <div>
            <h2>Licence &amp; Document Verification Workbench</h2>
            <p>Verify HLPC registration numbers, annual practising licences, and academic certificates uploaded by professionals.</p>
        </div>
        <div class="sp"></div>
        @if($tab === 'licenses')
            <select wire:model.live="statusFilter" style="height:36px;border-radius:8px;border:1px solid var(--bd);background:var(--card);padding:0 10px">
                <option value="">All Licence Statuses</option>
                @foreach(\App\Enums\LicenseStatus::cases() as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
            </select>
        @endif
    </div>

    <div class="clc-tabs">
        <button wire:click="$set('tab', 'licenses')" class="clc-tab {{ $tab === 'licenses' ? 'on' : '' }}">Professional Licences</button>
        <button wire:click="$set('tab', 'documents')" class="clc-tab {{ $tab === 'documents' ? 'on' : '' }}">Academic Certificates &amp; CVs</button>
    </div>

    @if($tab === 'licenses')
        <div class="card rise">
            <div class="tw">
                <table>
                    <thead><tr><th>Professional</th><th>Registration &amp; Licence</th><th>Expiry</th><th>Status</th><th style="text-align:right">Verification Actions</th></tr></thead>
                    <tbody>
                        @forelse($licenses as $lic)
                            <tr>
                                <td>
                                    <div class="t">{{ $lic->professionalProfile->user->name }}</div>
                                    <div class="s">{{ $lic->professionalProfile->user->email }} · {{ $lic->professionalProfile->region?->name }}</div>
                                </td>
                                <td>
                                    <div class="t">{{ $lic->registration_number }}</div>
                                    <div class="s">{{ $lic->regulatory_body }} {{ $lic->license_number ? '· '.$lic->license_number : '' }}</div>
                                    @if($lic->rejection_reason)<div class="s" style="color:var(--red)">Rejected: {{ $lic->rejection_reason }}</div>@endif
                                </td>
                                <td>{{ $lic->expiry_date?->format('d M Y') ?? '—' }}</td>
                                <td><span class="bdg {{ $lic->status->badgeClass() }}">{{ $lic->status->label() }}</span></td>
                                <td style="text-align:right">
                                    <div class="act" style="justify-content:flex-end">
                                        @if($lic->document_path)
                                            <a href="{{ route('documents.license.download', $lic) }}" class="btn sm sec">File</a>
                                        @endif
                                        <button wire:click="approveLicense({{ $lic->id }})" class="btn sm">Approve</button>
                                        <button wire:click="startReject({{ $lic->id }})" class="btn sm dng">Reject</button>
                                        @if($lic->status === \App\Enums\LicenseStatus::Active)
                                            <button wire:click="markExpired({{ $lic->id }})" class="btn sm soft">Expire</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="empty">No licence records found.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div style="margin-top:14px">{{ $licenses->links() }}</div>
        </div>
    @else
        <div class="card rise">
            <div class="tw">
                <table>
                    <thead><tr><th>Professional</th><th>Document</th><th>Type</th><th>Status</th><th style="text-align:right">Actions</th></tr></thead>
                    <tbody>
                        @forelse($documents as $doc)
                            <tr>
                                <td><div class="t">{{ $doc->professionalProfile->user->name }}</div></td>
                                <td><div class="t">{{ $doc->title }}</div><div class="s">{{ $doc->original_name }}</div></td>
                                <td><span class="bdg en">{{ $doc->type->label() }}</span></td>
                                <td><span class="bdg {{ $doc->verification_status->badgeClass() }}">{{ $doc->verification_status->label() }}</span></td>
                                <td style="text-align:right">
                                    <div class="act" style="justify-content:flex-end">
                                        <a href="{{ route('documents.professional.download', $doc) }}" class="btn sm sec">Download</a>
                                        <button wire:click="verifyDocument({{ $doc->id }}, 'verified')" class="btn sm">Verify</button>
                                        <button wire:click="verifyDocument({{ $doc->id }}, 'rejected')" class="btn sm dng">Reject</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="empty">No uploaded documents found.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div style="margin-top:14px">{{ $documents->links() }}</div>
        </div>
    @endif

    @if($rejectingLicenseId)
        <div class="modal-backdrop-lw">
            <div class="modal-box-lw">
                <h4 style="margin-bottom:12px">Reject Professional Licence</h4>
                <form wire:submit="rejectLicense">
                    <div class="fld">
                        <label>Rejection Reason (Sent to Professional)</label>
                        <textarea wire:model="rejectionReason" rows="3" required placeholder="e.g. Uploaded scan is illegible or registration number does not match HLPC records."></textarea>
                        @error('rejectionReason')<span class="err-msg">{{ $message }}</span>@enderror
                    </div>
                    <div style="display:flex;gap:10px;justify-content:flex-end">
                        <button type="button" wire:click="$set('rejectingLicenseId', null)" class="btn sec">Cancel</button>
                        <x-button type="submit" target="rejectLicense" variant="danger">Confirm Rejection</x-button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
