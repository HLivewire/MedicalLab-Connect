<div>
    <div class="ph rise">
        <div>
            <h2>Institution Profile &amp; Verification</h2>
            <p>Maintain accurate facility information and submit regulatory documents for platform verification.</p>
        </div>
        <div class="sp"></div>
        <span class="bdg {{ $institution->verification_status->badgeClass() }}" style="padding:6px 14px;font-size:12.5px">
            Status: {{ $institution->verification_status->label() }}
        </span>
    </div>

    <form wire:submit="saveProfile" class="card rise" style="margin-bottom:20px">
        <h4 style="margin-bottom:14px">Institutional Information</h4>
        <div class="form-grid">
            <div class="fld"><label>Institution Name</label><input type="text" wire:model="name" required>@error('name')<span class="err-msg">{{ $message }}</span>@enderror</div>
            <div class="fld">
                <label>Institution Type</label>
                <select wire:model="institution_type" required>
                    @foreach(\App\Enums\InstitutionType::cases() as $t)
                        <option value="{{ $t->value }}">{{ $t->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="fld"><label>MoH / Facility Registration Number</label><input type="text" wire:model="registration_number" required>@error('registration_number')<span class="err-msg">{{ $message }}</span>@enderror</div>
            <div class="fld">
                <label>Region (Tanzania)</label>
                <select wire:model.live="region_id" required>
                    <option value="">Select region...</option>
                    @foreach($regions as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach
                </select>
            </div>
            <div class="fld">
                <label>District</label>
                <select wire:model="district_id">
                    <option value="">Select district...</option>
                    @foreach($districts as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
                </select>
            </div>
            <div class="fld"><label>Physical Address</label><input type="text" wire:model="address" required></div>
            <div class="fld"><label>Official Contact Email</label><input type="email" wire:model="contact_email" required></div>
            <div class="fld"><label>Official Phone</label><input type="text" wire:model="contact_phone" required></div>
            <div class="fld"><label>Website (Optional)</label><input type="url" wire:model="website" placeholder="https://"></div>
        </div>
        <div class="fld"><label>Institution Overview &amp; Laboratory Services</label><textarea wire:model="description" rows="4" required></textarea></div>
        <x-button type="submit" target="saveProfile">Save Institution Profile</x-button>
    </form>

    <div class="dgrid rise">
        <form wire:submit="uploadDocument" class="card">
            <h4 style="margin-bottom:12px">Submit Supporting Verification Document</h4>
            <div class="fld">
                <label>Document Category</label>
                <select wire:model="document_type">
                    <option value="MoH Facility Registration">MoH Facility Registration</option>
                    <option value="Private Lab Operating Licence">Private Lab Operating Licence</option>
                    <option value="BRELA Incorporation Certificate">BRELA Certificate</option>
                    <option value="ISO 15189 / Accreditation Certificate">Accreditation Certificate</option>
                </select>
            </div>
            <div class="fld">
                <label>Document Title</label>
                <input type="text" wire:model="document_title" placeholder="e.g. 2026 Ministry of Health Lab Operating Permit" required>
                @error('document_title')<span class="err-msg">{{ $message }}</span>@enderror
            </div>
            <div class="fld">
                <label>Upload File (PDF/JPG/PNG, max 6MB — Protected Private Storage)</label>
                <input type="file" wire:model="document_file" required>
                @error('document_file')<span class="err-msg">{{ $message }}</span>@enderror
            </div>
            <x-button type="submit" target="uploadDocument">Upload Supporting Document</x-button>
        </form>

        <div class="card">
            <h4 style="margin-bottom:12px">Submitted Verification Documents</h4>
            <div class="tw">
                <table>
                    <thead><tr><th>Document</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @forelse($institution->documents as $doc)
                            <tr>
                                <td>
                                    <div class="t">{{ $doc->title }}</div>
                                    <div class="s">{{ $doc->document_type }} · {{ $doc->original_name }}</div>
                                </td>
                                <td><span class="bdg {{ $doc->verification_status->badgeClass() }}">{{ $doc->verification_status->label() }}</span></td>
                                <td style="text-align:right">
                                    <div class="act" style="justify-content:flex-end">
                                        <a href="{{ route('documents.institution.download', $doc) }}" class="btn sm soft">Download</a>
                                        <button wire:click="deleteDocument({{ $doc->id }})" class="btn sm dng">Delete</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3"><div class="empty">No supporting documents uploaded yet.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
