<div>
    <div class="ph rise">
        <div>
            <h2>Job Vacancies</h2>
            <p>Post and manage laboratory job vacancies. All newly posted vacancies require administrator approval before appearing live.</p>
        </div>
        <div class="sp"></div>
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search vacancies..." style="height:36px;border-radius:8px;border:1px solid var(--bd);background:var(--card);padding:0 12px;min-width:190px">
        <select wire:model.live="statusFilter" style="height:36px;border-radius:8px;border:1px solid var(--bd);background:var(--card);padding:0 10px">
            <option value="">All Statuses</option>
            @foreach(\App\Enums\JobStatus::cases() as $js)<option value="{{ $js->value }}">{{ $js->label() }}</option>@endforeach
        </select>
        @if($institution->isVerified())
            <button type="button" wire:click="createNew" class="btn">+ Post New Vacancy</button>
        @else
            <a href="{{ route('employer.institution') }}" class="btn sec">Complete Verification to Post</a>
        @endif
    </div>

    @if($showForm)
        <form wire:submit="save" class="card rise" style="margin-bottom:20px">
            <div class="sechd">
                <h4>{{ $editingId ? 'Edit Job Vacancy' : 'Post New Laboratory Vacancy' }}</h4>
                <div class="sp"></div>
                <button type="button" wire:click="$set('showForm', false)" class="btn sm sec">Cancel</button>
            </div>
            <div class="form-grid">
                <div class="fld"><label>Job Title</label><input type="text" wire:model="title" required placeholder="e.g. Clinical Microbiology Technologist">@error('title')<span class="err-msg">{{ $message }}</span>@enderror</div>
                <div class="fld">
                    <label>Specialization</label>
                    <select wire:model="specialization_id">
                        <option value="">General Medical Lab</option>
                        @foreach($specializations as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                    </select>
                </div>
                <div class="fld">
                    <label>Required Lab Cadre</label>
                    <select wire:model="cadre_required">
                        <option value="">Any Qualified Cadre</option>
                        @foreach(\App\Enums\LabCadre::cases() as $c)<option value="{{ $c->value }}">{{ $c->label() }}</option>@endforeach
                    </select>
                </div>
                <div class="fld">
                    <label>Employment Type</label>
                    <select wire:model="employment_type" required>
                        @foreach(\App\Enums\EmploymentType::cases() as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach
                    </select>
                </div>
                <div class="fld">
                    <label>Location (Region)</label>
                    <select wire:model="region_id" required>
                        <option value="">Select region...</option>
                        @foreach($regions as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach
                    </select>
                </div>
                <div class="fld"><label>Application Deadline</label><input type="date" wire:model="application_deadline" required>@error('application_deadline')<span class="err-msg">{{ $message }}</span>@enderror</div>
                <div class="fld"><label>Min Experience (Years)</label><input type="number" wire:model="min_experience_years" min="0" max="40" required></div>
                <div class="fld"><label>Salary Min (TZS, Optional)</label><input type="number" wire:model="salary_min" step="50000"></div>
                <div class="fld"><label>Salary Max (TZS, Optional)</label><input type="number" wire:model="salary_max" step="50000">@error('salary_max')<span class="err-msg">{{ $message }}</span>@enderror</div>
            </div>
            <div class="fld"><label>Detailed Job Description</label><textarea wire:model="description" rows="4" required></textarea>@error('description')<span class="err-msg">{{ $message }}</span>@enderror</div>
            <div class="fld"><label>Employment Requirements &amp; Qualifications</label><textarea wire:model="requirements" rows="4" required></textarea>@error('requirements')<span class="err-msg">{{ $message }}</span>@enderror</div>
            <div style="display:flex;gap:18px;flex-wrap:wrap;margin-bottom:14px">
                <label style="display:inline-flex;align-items:center;gap:6px;font-weight:600"><input type="checkbox" wire:model="show_salary"> Display salary publicly</label>
                <label style="display:inline-flex;align-items:center;gap:6px;font-weight:600"><input type="checkbox" wire:model="require_active_license"> Require active HLPC licence</label>
            </div>
            <x-button type="submit" target="save">{{ $editingId ? 'Save Changes' : 'Submit Vacancy for Approval' }}</x-button>
        </form>
    @endif

    <div class="card rise">
        <div class="tw">
            <table>
                <thead><tr><th>Vacancy</th><th>Location &amp; Type</th><th>Deadline</th><th>Approval</th><th>Status</th><th>Applicants</th><th style="text-align:right">Actions</th></tr></thead>
                <tbody>
                    @forelse($vacancies as $v)
                        <tr>
                            <td>
                                <div class="t">{{ $v->title }}</div>
                                <div class="s">{{ $v->formattedSalary() }}</div>
                                @if($v->rejection_reason)<div class="s" style="color:var(--red)">Admin note: {{ $v->rejection_reason }}</div>@endif
                            </td>
                            <td>{{ $v->region?->name ?? 'Tanzania' }} · {{ $v->employment_type->label() }}</td>
                            <td>{{ $v->application_deadline?->format('d M Y') }}</td>
                            <td><span class="bdg {{ $v->approval_status->badgeClass() }}">{{ $v->approval_status->label() }}</span></td>
                            <td><span class="bdg {{ $v->status->badgeClass() }}">{{ $v->status->label() }}</span></td>
                            <td><b>{{ $v->applications_count }}</b></td>
                            <td style="text-align:right">
                                <div class="act" style="justify-content:flex-end">
                                    <button type="button" wire:click="edit({{ $v->id }})" class="btn sm sec">Edit</button>
                                    <x-button size="sm" variant="soft" wire:click="toggleStatus({{ $v->id }})" target="toggleStatus({{ $v->id }})">{{ $v->status === \App\Enums\JobStatus::Open ? 'Close' : 'Reopen' }}</x-button>
                                    <button type="button"
                                            @click="clcConfirm($wire, 'deleteVacancy', [{{ $v->id }}], { title: 'Delete job vacancy?', text: 'Are you sure you want to delete {{ addslashes($v->title) }}?', confirmText: 'Yes, delete' })"
                                            class="btn sm dng">
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty">No job vacancies created yet.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top:14px">{{ $vacancies->links() }}</div>
    </div>
</div>
