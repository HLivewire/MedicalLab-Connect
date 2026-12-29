@php($isExpiredRenewalOnly = ! auth()->user()->isAccountApproved() && auth()->user()->hasExpiredLicense())
<div>
    <div class="ph rise">
        <div>
            <h2>{{ $isExpiredRenewalOnly ? 'Renew Practising Licence' : 'Licences, Education & Work Experience' }}</h2>
            <p>{{ $isExpiredRenewalOnly ? 'Upload your renewed HLPC practising licence below. Full dashboard access will be restored once approved.' : 'Submit your HLPC registration & practising licence for verification and build your clinical history.' }}</p>
        </div>
    </div>

    @if($isExpiredRenewalOnly)
        <div class="alert-soft rise" style="margin-bottom:18px;border-color:var(--org)">
            <b>Licence Renewal Mode:</b> Submit your newly renewed practising licence below. Other workspace tabs will unlock automatically once your new licence is approved.
        </div>
    @else
        <div class="clc-tabs">
            <button type="button" wire:click="$set('tab', 'licenses')" class="clc-tab {{ $tab === 'licenses' ? 'on' : '' }}">Professional Licences ({{ $profile->licenses->count() }})</button>
            <button type="button" wire:click="$set('tab', 'education')" class="clc-tab {{ $tab === 'education' ? 'on' : '' }}">Educational Background ({{ $profile->educations->count() }})</button>
            <button type="button" wire:click="$set('tab', 'experience')" class="clc-tab {{ $tab === 'experience' ? 'on' : '' }}">Work Experience ({{ $profile->workExperiences->count() }})</button>
        </div>
    @endif

    @if($tab === 'licenses')
        <div class="dgrid">
            <form wire:submit="submitLicense" class="card">
                <h4 style="margin-bottom:12px">Submit Licence / Renewal</h4>
                <div class="fld">
                    <label>Regulatory Body</label>
                    <input type="text" wire:model="regulatory_body" required>
                </div>
                <div class="form-grid">
                    <div class="fld">
                        <label>Registration Number</label>
                        <input type="text" wire:model="registration_number" placeholder="e.g. HLPC-SCI-2026-1042" required>
                        @error('registration_number')<span class="err-msg">{{ $message }}</span>@enderror
                    </div>
                    <div class="fld">
                        <label>Annual Practising Licence No.</label>
                        <input type="text" wire:model="license_number" placeholder="e.g. LIC-2026-9910">
                    </div>
                    <div class="fld">
                        <label>Issue Date</label>
                        <input type="date" wire:model="issue_date" required>
                        @error('issue_date')<span class="err-msg">{{ $message }}</span>@enderror
                    </div>
                    <div class="fld">
                        <label>Expiry Date</label>
                        <input type="date" wire:model="expiry_date" required>
                        @error('expiry_date')<span class="err-msg">{{ $message }}</span>@enderror
                    </div>
                </div>
                <div class="fld">
                    <label>Upload Licence Copy (PDF/JPG/PNG, max 5MB — Stored Privately)</label>
                    <input type="file" wire:model="license_file" accept=".pdf,.jpg,.jpeg,.png">
                    @error('license_file')<span class="err-msg">{{ $message }}</span>@enderror
                </div>
                <x-button type="submit" target="submitLicense">{{ $isExpiredRenewalOnly ? 'Submit Renewed Licence' : 'Submit for Verification' }}</x-button>
            </form>

            <div class="card">
                <h4 style="margin-bottom:12px">My Licence Records</h4>
                <div class="tw">
                    <table>
                        <thead><tr><th>Registration &amp; Body</th><th>Expiry</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                            @forelse($profile->licenses as $lic)
                                <tr>
                                    <td>
                                        <div class="t">{{ $lic->registration_number }}</div>
                                        <div class="s">{{ $lic->regulatory_body }}</div>
                                        @if($lic->rejection_reason)
                                            <div class="s" style="color:var(--red)">Reason: {{ $lic->rejection_reason }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $lic->expiry_date?->format('d M Y') ?? '—' }}</td>
                                    <td><span class="bdg {{ $lic->status->badgeClass() }}">{{ $lic->status->label() }}</span></td>
                                    <td style="text-align:right">
                                        @if($lic->document_path)
                                            <a href="{{ route('documents.license.download', $lic) }}" class="btn sm soft">Download</a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4"><div class="empty">No licence records submitted yet.</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @elseif($tab === 'education')
        <div class="dgrid">
            <form wire:submit="addEducation" class="card">
                <h4 style="margin-bottom:12px">Add Educational Qualification</h4>
                <div class="fld">
                    <label>University / College</label>
                    <input type="text" wire:model="institution_name" placeholder="e.g. MUHAS, KCMC, CUHAS" required>
                    @error('institution_name')<span class="err-msg">{{ $message }}</span>@enderror
                </div>
                <div class="form-grid">
                    <div class="fld">
                        <label>Qualification Level</label>
                        <select wire:model="qualification_level">
                            <option value="Certificate">Certificate</option>
                            <option value="Diploma">Diploma</option>
                            <option value="Bachelor Degree">Bachelor Degree</option>
                            <option value="Master Degree">Master Degree</option>
                            <option value="PhD / Fellowship">PhD / Fellowship</option>
                        </select>
                    </div>
                    <div class="fld">
                        <label>Field of Study</label>
                        <input type="text" wire:model="field_of_study" required>
                    </div>
                    <div class="fld">
                        <label>Start Year</label>
                        <input type="number" wire:model="start_year" placeholder="2018" required>
                    </div>
                    <div class="fld">
                        <label>Graduation Year</label>
                        <input type="number" wire:model="end_year" placeholder="2021">
                    </div>
                </div>
                <x-button type="submit" target="addEducation">Add Education</x-button>
            </form>

            <div class="card">
                <h4 style="margin-bottom:12px">Academic History</h4>
                <div class="tw">
                    <table>
                        <thead><tr><th>Qualification</th><th>Institution</th><th>Years</th><th></th></tr></thead>
                        <tbody>
                            @forelse($profile->educations as $edu)
                                <tr>
                                    <td><div class="t">{{ $edu->qualification_level }}</div><div class="s">{{ $edu->field_of_study }}</div></td>
                                    <td>{{ $edu->institution_name }}</td>
                                    <td>{{ $edu->start_year }} – {{ $edu->end_year ?? 'Present' }}</td>
                                    <td style="text-align:right"><button wire:click="deleteEducation({{ $edu->id }})" class="btn sm dng">Remove</button></td>
                                </tr>
                            @empty
                                <tr><td colspan="4"><div class="empty">No education added yet.</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @else
        <div class="dgrid">
            <form wire:submit="addExperience" class="card">
                <h4 style="margin-bottom:12px">Add Work Experience</h4>
                <div class="form-grid">
                    <div class="fld"><label>Hospital / Laboratory</label><input type="text" wire:model="organization_name" required></div>
                    <div class="fld"><label>Job Title</label><input type="text" wire:model="job_title" required></div>
                    <div class="fld"><label>Department</label><input type="text" wire:model="department" placeholder="e.g. Microbiology"></div>
                    <div class="fld"><label>Start Date</label><input type="date" wire:model="start_date" required></div>
                    <div class="fld"><label>End Date</label><input type="date" wire:model="end_date" @disabled($is_current)></div>
                </div>
                <label style="display:inline-flex;align-items:center;gap:8px;margin-bottom:12px;font-weight:600;cursor:pointer">
                    <input type="checkbox" wire:model.live="is_current"> I currently work here
                </label>
                <div class="fld"><label>Key Responsibilities &amp; Equipment Operated</label><textarea wire:model="responsibilities" rows="3"></textarea></div>
                <x-button type="submit" target="addExperience">Add Experience</x-button>
            </form>

            <div class="card">
                <h4 style="margin-bottom:12px">Clinical Work History</h4>
                <div class="tw">
                    <table>
                        <thead><tr><th>Role &amp; Organization</th><th>Period</th><th></th></tr></thead>
                        <tbody>
                            @forelse($profile->workExperiences as $exp)
                                <tr>
                                    <td>
                                        <div class="t">{{ $exp->job_title }}</div>
                                        <div class="s">{{ $exp->organization_name }}{{ $exp->department ? ' · '.$exp->department : '' }}</div>
                                    </td>
                                    <td>{{ $exp->start_date?->format('M Y') }} – {{ $exp->is_current ? 'Present' : $exp->end_date?->format('M Y') }}</td>
                                    <td style="text-align:right"><button wire:click="deleteExperience({{ $exp->id }})" class="btn sm dng">Remove</button></td>
                                </tr>
                            @empty
                                <tr><td colspan="3"><div class="empty">No work experience recorded yet.</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
