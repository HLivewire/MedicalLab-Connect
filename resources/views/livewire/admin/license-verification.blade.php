<div>
    <div class="ph rise">
        <div>
            <h2>Licence &amp; Document Verification Workbench</h2>
            <p>Inspect HLPC licences, start/expiry dates, renewal submissions, education levels, and academic certificates.</p>
        </div>
        <div class="sp"></div>
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search name, email, or reg no..." style="height:36px;border-radius:8px;border:1px solid var(--bd);background:var(--card);padding:0 12px;min-width:220px">
        @if($tab === 'licenses')
            <select wire:model.live="statusFilter" style="height:36px;border-radius:8px;border:1px solid var(--bd);background:var(--card);padding:0 10px">
                <option value="">All Licence Statuses</option>
                @foreach(\App\Enums\LicenseStatus::cases() as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
            </select>
        @endif
    </div>

    @if(($renewalSummary['submitted'] ?? 0) > 0 || ($renewalSummary['not_submitted'] ?? 0) > 0)
        <div class="alert-soft rise" style="margin-bottom:16px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;border-color:var(--pri)">
            <div>
                <b>Expired Licence Renewal Status:</b>
                <span class="bdg ok" style="margin-left:6px">New Licence Submitted: {{ $renewalSummary['submitted'] }}</span>
                <span class="bdg {{ $renewalSummary['not_submitted'] > 0 ? 'er' : 'en' }}" style="margin-left:6px">Not Submitted: {{ $renewalSummary['not_submitted'] }}</span>
            </div>
            <button type="button" wire:click="$set('statusFilter', 'expired')" class="btn sm sec">Show Expired</button>
        </div>
    @endif

    <div class="clc-tabs">
        <button type="button" wire:click="$set('tab', 'licenses')" class="clc-tab {{ $tab === 'licenses' ? 'on' : '' }}">Professional Licences</button>
        <button type="button" wire:click="$set('tab', 'documents')" class="clc-tab {{ $tab === 'documents' ? 'on' : '' }}">Academic Certificates &amp; CVs</button>
    </div>

    @if($tab === 'licenses')
        <div class="card rise">
            <div class="tw">
                <table>
                    <thead>
                        <tr>
                            <th>Lab Specialist</th>
                            <th>Registration &amp; Education</th>
                            <th>Validity Period</th>
                            <th>Status &amp; Renewal</th>
                            <th style="text-align:right">Verification Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($licenses as $lic)
                            @php
                                $profile = $lic->professionalProfile;
                                $certDocs = $profile?->documents ?? collect();
                                $profileLicenses = $profile?->licenses ?? collect();
                                $hasNewerPending = $lic->status === \App\Enums\LicenseStatus::Expired
                                    && $profileLicenses->contains(fn ($other) => $other->id > $lic->id && $other->status === \App\Enums\LicenseStatus::PendingVerification);
                                $hasNewerActive = $lic->status === \App\Enums\LicenseStatus::Expired
                                    && $profileLicenses->contains(fn ($other) => $other->id > $lic->id && $other->status === \App\Enums\LicenseStatus::Active);
                                $isRenewalSubmission = $lic->status === \App\Enums\LicenseStatus::PendingVerification
                                    && $profileLicenses->contains(fn ($other) => $other->id < $lic->id && $other->status === \App\Enums\LicenseStatus::Expired);
                            @endphp
                            <tr>
                                <td>
                                    <div class="t">{{ $profile?->user?->name }}</div>
                                    <div class="s">{{ $profile?->user?->email }} · {{ $profile?->region?->name ?? 'Tanzania' }}</div>
                                    @if($profile?->highest_qualification)
                                        <div class="s" style="color:var(--pri);font-weight:600;">{{ $profile->highest_qualification }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="t">{{ $lic->registration_number }}</div>
                                    <div class="s">{{ $lic->regulatory_body }} {{ $lic->license_number ? '· '.$lic->license_number : '' }}</div>
                                    @if($certDocs->isNotEmpty())
                                        <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:4px;">
                                            @foreach($certDocs->take(2) as $doc)
                                                <button type="button" wire:click="previewDocument({{ $doc->id }})" class="btn sm sec" style="height:24px;padding:0 8px;font-size:11px;">
                                                    Preview {{ \Illuminate\Support\Str::limit($doc->title, 18) }}
                                                </button>
                                            @endforeach
                                        </div>
                                    @endif
                                    @if($lic->rejection_reason)<div class="s" style="color:var(--red)">Rejected: {{ $lic->rejection_reason }}</div>@endif
                                </td>
                                <td>
                                    <div class="t">{{ $lic->issue_date?->format('d M Y') ?? '—' }} → {{ $lic->expiry_date?->format('d M Y') ?? '—' }}</div>
                                    @if($lic->expiry_date)
                                        <div class="s">{{ $lic->expiry_date->isPast() ? 'Expired '.$lic->expiry_date->diffForHumans() : 'Expires '.$lic->expiry_date->diffForHumans() }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="bdg {{ $lic->status->badgeClass() }}">{{ $lic->status->label() }}</span>
                                    @if($isRenewalSubmission)
                                        <div style="margin-top:4px"><span class="bdg ok">New Licence Submitted</span></div>
                                    @elseif($lic->status === \App\Enums\LicenseStatus::Expired)
                                        @if($hasNewerActive)
                                            <div style="margin-top:4px"><span class="bdg ok">Renewed &amp; Active</span></div>
                                        @elseif($hasNewerPending)
                                            <div style="margin-top:4px"><span class="bdg en">New Licence Submitted</span></div>
                                        @else
                                            <div style="margin-top:4px"><span class="bdg er">New Licence Not Submitted</span></div>
                                        @endif
                                    @endif
                                </td>
                                <td style="text-align:right">
                                    <div class="act" style="justify-content:flex-end">
                                        @if($lic->document_path)
                                            <button type="button" wire:click="previewLicense({{ $lic->id }})" class="btn sm sec">Preview</button>
                                        @endif
                                        @if($lic->status !== \App\Enums\LicenseStatus::Active)
                                            <x-button size="sm" wire:click="approveLicense({{ $lic->id }})" target="approveLicense({{ $lic->id }})">Approve</x-button>
                                        @endif
                                        @if($lic->status !== \App\Enums\LicenseStatus::Rejected)
                                            <button type="button" wire:click="startReject({{ $lic->id }})" class="btn sm dng">Reject</button>
                                        @endif
                                        @if($lic->status === \App\Enums\LicenseStatus::Active)
                                            <button type="button"
                                                    @click="clcConfirm($wire, 'markExpired', [{{ $lic->id }}], { title: 'Mark licence as expired?', text: 'The specialist will be notified and their workspace features will be paused until they upload a renewed licence.', confirmText: 'Yes, mark expired' })"
                                                    class="btn sm soft">
                                                Expire
                                            </button>
                                        @endif
                                        <button type="button"
                                                @click="clcConfirm($wire, 'deleteLicense', [{{ $lic->id }}], { title: 'Delete licence record?', text: 'This will permanently delete licence {{ addslashes($lic->registration_number) }} and its stored file.', confirmText: 'Yes, delete' })"
                                                class="btn sm dng">
                                            Delete
                                        </button>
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
                    <thead><tr><th>Lab Specialist</th><th>Document</th><th>Type</th><th>Status</th><th style="text-align:right">Actions</th></tr></thead>
                    <tbody>
                        @forelse($documents as $doc)
                            <tr>
                                <td>
                                    <div class="t">{{ $doc->professionalProfile?->user?->name }}</div>
                                    <div class="s">{{ $doc->professionalProfile?->user?->email }}</div>
                                </td>
                                <td><div class="t">{{ $doc->title }}</div><div class="s">{{ $doc->original_name }}</div></td>
                                <td><span class="bdg en">{{ $doc->type->label() }}</span></td>
                                <td><span class="bdg {{ $doc->verification_status->badgeClass() }}">{{ $doc->verification_status->label() }}</span></td>
                                <td style="text-align:right">
                                    <div class="act" style="justify-content:flex-end">
                                        <button type="button" wire:click="previewDocument({{ $doc->id }})" class="btn sm sec">Preview</button>
                                        <a href="{{ route('documents.professional.download', $doc) }}" class="btn sm sec">Download</a>
                                        <x-button size="sm" wire:click="verifyDocument({{ $doc->id }}, 'verified')" target="verifyDocument({{ $doc->id }}, 'verified')">Verify</x-button>
                                        <x-button size="sm" variant="danger" wire:click="verifyDocument({{ $doc->id }}, 'rejected')" target="verifyDocument({{ $doc->id }}, 'rejected')">Reject</x-button>
                                        <button type="button"
                                                @click="clcConfirm($wire, 'deleteDocument', [{{ $doc->id }}], { title: 'Delete document?', text: 'This will permanently delete {{ addslashes($doc->title) }}.', confirmText: 'Yes, delete' })"
                                                class="btn sm dng">
                                            Delete
                                        </button>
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
                        <label>Rejection Reason (Sent to Specialist)</label>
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

    <x-document-preview-modal
        :url="$previewUrl"
        :download-url="$previewDownloadUrl"
        :title="$previewTitle"
        :is-image="$previewIsImage"
    />
</div>
