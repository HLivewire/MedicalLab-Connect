<div>
    <div class="ph rise">
        <div>
            <h2>Institution Profile &amp; Verification</h2>
            <p>Maintain accurate hospital/laboratory details, TIN &amp; licence records, facility logo, and regulatory documents.</p>
        </div>
        <div class="sp"></div>
        <span class="bdg {{ $institution->verification_status->badgeClass() }}" style="padding:6px 14px;font-size:12.5px">
            Status: {{ $institution->verification_status->label() }}
        </span>
    </div>

    <form wire:submit="saveProfile" class="card rise" style="margin-bottom:20px">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;margin-bottom:18px;padding-bottom:16px;border-bottom:1px solid var(--bd);">
            <div style="display:flex;align-items:center;gap:14px;">
                @if($logo)
                    <img src="{{ $logo->temporaryUrl() }}" alt="Logo Preview" style="width:62px;height:62px;border-radius:12px;object-fit:cover;border:1px solid var(--bd);background:var(--bg);">
                @elseif($currentLogoPath)
                    <img src="{{ asset($currentLogoPath) }}" alt="{{ $institution->name }}" style="width:62px;height:62px;border-radius:12px;object-fit:cover;border:1px solid var(--bd);background:var(--bg);">
                @else
                    <div style="width:62px;height:62px;border-radius:12px;background:var(--pri-soft);color:var(--pri);display:grid;place-items:center;font-weight:800;font-size:20px;">
                        {{ strtoupper(mb_substr($institution->name, 0, 2)) }}
                    </div>
                @endif
                <div>
                    <h4 style="margin:0 0 4px">Facility Logo &amp; Information</h4>
                    <div class="s">Upload PNG, JPG, or WebP (max 2MB) to display on your public institution card.</div>
                </div>
            </div>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <label class="btn sm sec" style="cursor:pointer;margin:0;">
                    <input type="file" wire:model="logo" accept=".jpg,.jpeg,.png,.webp" style="display:none;">
                    {{ $currentLogoPath ? 'Change Logo' : 'Upload Logo' }}
                </label>
                @if($currentLogoPath)
                    <x-button size="sm" variant="danger" wire:click="removeLogo" target="removeLogo">Remove</x-button>
                @endif
            </div>
        </div>
        @error('logo')<div class="err-msg" style="margin-bottom:12px">{{ $message }}</div>@enderror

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
            <div class="fld"><label>TIN Number</label><input type="text" wire:model="tin_number" required placeholder="e.g. 123-456-789">@error('tin_number')<span class="err-msg">{{ $message }}</span>@enderror</div>
            <div class="fld"><label>MoH / Facility Registration No. (Optional)</label><input type="text" wire:model="registration_number">@error('registration_number')<span class="err-msg">{{ $message }}</span>@enderror</div>
            <div class="fld"><label>Operating Licence Start Date</label><input type="date" wire:model="license_start_date">@error('license_start_date')<span class="err-msg">{{ $message }}</span>@enderror</div>
            <div class="fld"><label>Operating Licence Expiry Date</label><input type="date" wire:model="license_expiry_date">@error('license_expiry_date')<span class="err-msg">{{ $message }}</span>@enderror</div>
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
                                        @if(in_array(strtolower(pathinfo($doc->file_path, PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'webp']))
                                            <button type="button" wire:click="previewDocument({{ $doc->id }})" class="btn sm sec">Preview</button>
                                        @endif
                                        <a href="{{ route('documents.institution.download', $doc) }}" class="btn sm soft">Download</a>
                                        <button type="button"
                                                @click="clcConfirm($wire, 'deleteDocument', [{{ $doc->id }}], { title: 'Delete document?', text: 'Are you sure you want to remove {{ addslashes($doc->title) }}?', confirmText: 'Yes, delete' })"
                                                class="btn sm dng">
                                            Delete
                                        </button>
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

    <x-document-preview-modal
        :url="$previewUrl"
        :download-url="$previewDownloadUrl"
        :title="$previewTitle"
        :is-image="$previewIsImage"
    />
</div>
