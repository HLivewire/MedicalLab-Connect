<div>
    <div class="ph rise">
        <div>
            <h2>Professional Profile &amp; Availability</h2>
            <p>Update your profile photo, gender avatar preference, specializations, skills, and employment availability.</p>
        </div>
        <div class="sp"></div>
        <a href="{{ route('professionals.show', auth()->user()->professionalProfile->slug) }}" target="_blank" class="btn sec">View Public Profile</a>
    </div>

    <form wire:submit="save" class="card rise">
        <!-- Profile Photo Upload -->
        <div style="display:flex;align-items:center;gap:18px;flex-wrap:wrap;padding-bottom:18px;margin-bottom:18px;border-bottom:1px solid var(--bd)">
            <img src="{{ $photo ? $photo->temporaryUrl() : $currentPhotoUrl }}" alt="Profile Photo" style="width:84px;height:84px;border-radius:50%;object-fit:cover;border:3px solid var(--pri-soft);background:var(--bg)">
            <div style="flex:1;min-width:220px">
                <h4 style="margin-bottom:4px">Profile Photo</h4>
                <p class="sub-t" style="margin-bottom:10px">Upload a professional photo to display on Featured Professionals cards. If empty, your Male or Female avatar is used automatically.</p>
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                    <input type="file" wire:model="photo" accept=".jpg,.jpeg,.png,.webp" style="max-width:260px;font-size:12.5px">
                    @if($hasCustomPhoto)
                        <x-button type="button" wire:click="removePhoto" target="removePhoto" variant="danger" size="sm">Remove Photo</x-button>
                    @endif
                </div>
                @error('photo')<span class="err-msg">{{ $message }}</span>@enderror
            </div>
        </div>

        <h4 style="margin-bottom:14px">Personal &amp; Clinical Details</h4>
        <div class="form-grid">
            <div class="fld">
                <label>Full Name</label>
                <input type="text" wire:model="name" required>
                @error('name')<span class="err-msg">{{ $message }}</span>@enderror
            </div>
            <div class="fld">
                <label>Phone Number</label>
                <input type="text" wire:model="phone" required>
                @error('phone')<span class="err-msg">{{ $message }}</span>@enderror
            </div>
            <div class="fld">
                <label>Gender (Sets Default Avatar)</label>
                <select wire:model="gender" required>
                    <option value="male">Male</option>
                    <option value="female">Female</option>
                </select>
                @error('gender')<span class="err-msg">{{ $message }}</span>@enderror
            </div>
            <div class="fld">
                <label>Laboratory Cadre (HLPC)</label>
                <select wire:model="cadre" required>
                    <option value="">Select cadre...</option>
                    @foreach(\App\Enums\LabCadre::cases() as $c)
                        <option value="{{ $c->value }}">{{ $c->label() }}</option>
                    @endforeach
                </select>
                @error('cadre')<span class="err-msg">{{ $message }}</span>@enderror
            </div>
            <div class="fld">
                <label>Employment Availability</label>
                <select wire:model="availability_status" required>
                    @foreach(\App\Enums\AvailabilityStatus::cases() as $st)
                        <option value="{{ $st->value }}">{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="fld">
                <label>Highest Academic Qualification</label>
                <input type="text" wire:model="highest_qualification" placeholder="e.g. BSc Medical Laboratory Sciences (MUHAS)" required>
                @error('highest_qualification')<span class="err-msg">{{ $message }}</span>@enderror
            </div>
            <div class="fld">
                <label>Years of Clinical Lab Experience</label>
                <input type="number" wire:model="years_of_experience" min="0" max="60" required>
            </div>
            <div class="fld">
                <label>Region (Tanzania)</label>
                <select wire:model.live="region_id" required>
                    <option value="">Select region...</option>
                    @foreach($regions as $r)
                        <option value="{{ $r->id }}">{{ $r->name }}</option>
                    @endforeach
                </select>
                @error('region_id')<span class="err-msg">{{ $message }}</span>@enderror
            </div>
            <div class="fld">
                <label>District</label>
                <select wire:model="district_id">
                    <option value="">Select district...</option>
                    @foreach($districts as $d)
                        <option value="{{ $d->id }}">{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="fld">
            <label>Professional Headline</label>
            <input type="text" wire:model="headline" placeholder="e.g. Senior Hematology & ISO 15189 Quality Assurance Scientist" required>
            @error('headline')<span class="err-msg">{{ $message }}</span>@enderror
        </div>

        <div class="fld">
            <label>Professional Summary / Bio</label>
            <textarea wire:model="bio" rows="4" placeholder="Summarize your diagnostic laboratory experience, key analyzers, and achievements..."></textarea>
        </div>

        <div class="fld">
            <label>Laboratory Specializations</label>
            <div class="pill-list">
                @foreach($specializations as $spec)
                    <label class="pill-check">
                        <input type="checkbox" wire:model="selectedSpecializations" value="{{ $spec->id }}">
                        <span>{{ $spec->name }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="fld" style="margin-top:14px">
            <label>Technical &amp; Equipment Skills</label>
            <div class="pill-list">
                @foreach($skills as $skill)
                    <label class="pill-check">
                        <input type="checkbox" wire:model="selectedSkills" value="{{ $skill->id }}">
                        <span>{{ $skill->name }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-top:18px;padding-top:14px;border-top:1px solid var(--bd)">
            <label style="display:inline-flex;align-items:center;gap:8px;font-weight:700;cursor:pointer">
                <input type="checkbox" wire:model="is_public">
                Show my profile in the public Lab Professionals directory
            </label>
            <x-button type="submit" target="save">Save Profile Changes</x-button>
        </div>
    </form>
</div>
