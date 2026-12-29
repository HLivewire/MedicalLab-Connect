<?php

namespace App\Livewire\Professional;

use App\Enums\LicenseStatus;
use App\Enums\VerificationStatus;
use App\Models\Education;
use App\Models\ProfessionalLicense;
use App\Models\WorkExperience;
use App\Services\PrivateStorageService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.dashboard')]
#[Title('Licences & Credentials')]
class CredentialsManager extends Component
{
    use WithFileUploads;

    public string $tab = 'licenses';

    // Licence fields
    public string $regulatory_body = 'Health Laboratory Practitioners Council (HLPC)';

    public string $registration_number = '';

    public string $license_number = '';

    public ?string $issue_date = null;

    public ?string $expiry_date = null;

    public mixed $license_file = null;

    // Education fields
    public string $institution_name = '';

    public string $qualification_level = 'Bachelor Degree';

    public string $field_of_study = 'Medical Laboratory Sciences';

    public ?int $start_year = null;

    public ?int $end_year = null;

    // Work experience fields
    public string $organization_name = '';

    public string $job_title = '';

    public string $department = '';

    public ?string $start_date = null;

    public ?string $end_date = null;

    public bool $is_current = false;

    public string $responsibilities = '';

    public function submitLicense(PrivateStorageService $storage): void
    {
        $profile = auth()->user()->professionalProfile()->firstOrFail();

        $this->validate([
            'regulatory_body' => ['required', 'string', 'max:120'],
            'registration_number' => ['required', 'string', 'max:80', Rule::unique('professional_licenses', 'registration_number')],
            'license_number' => ['nullable', 'string', 'max:80'],
            'issue_date' => ['required', 'date'],
            'expiry_date' => ['required', 'date', 'after:issue_date'],
            'license_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $storedPath = null;
        if ($this->license_file) {
            $stored = $storage->store($this->license_file, 'private/licenses/'.$profile->id);
            $storedPath = $stored['path'];
        }

        ProfessionalLicense::create([
            'professional_profile_id' => $profile->id,
            'regulatory_body' => $this->regulatory_body,
            'registration_number' => $this->registration_number,
            'license_number' => $this->license_number ?: null,
            'issue_date' => $this->issue_date,
            'expiry_date' => $this->expiry_date,
            'status' => LicenseStatus::PendingVerification,
            'document_path' => $storedPath,
        ]);

        Cache::forget('admin_nav_badges');
        $this->reset(['registration_number', 'license_number', 'issue_date', 'expiry_date', 'license_file']);
        $this->dispatch('notify', message: 'Licence submitted for verification.');
    }

    public function addEducation(): void
    {
        $profile = auth()->user()->professionalProfile()->firstOrFail();

        $this->validate([
            'institution_name' => ['required', 'string', 'max:255'],
            'qualification_level' => ['required', 'string', 'max:80'],
            'field_of_study' => ['required', 'string', 'max:255'],
            'start_year' => ['required', 'integer', 'min:1970', 'max:'.(date('Y') + 1)],
            'end_year' => ['nullable', 'integer', 'gte:start_year', 'max:'.(date('Y') + 6)],
        ]);

        Education::create([
            'professional_profile_id' => $profile->id,
            'institution_name' => $this->institution_name,
            'qualification_level' => $this->qualification_level,
            'field_of_study' => $this->field_of_study,
            'start_year' => $this->start_year,
            'end_year' => $this->end_year,
            'verification_status' => VerificationStatus::Pending,
        ]);

        $this->reset(['institution_name', 'start_year', 'end_year']);
        $this->dispatch('notify', message: 'Educational background added.');
    }

    public function deleteEducation(int $id): void
    {
        $profile = auth()->user()->professionalProfile()->firstOrFail();
        $profile->educations()->where('id', $id)->delete();
        $this->dispatch('notify', message: 'Education record removed.');
    }

    public function addExperience(): void
    {
        $profile = auth()->user()->professionalProfile()->firstOrFail();

        $this->validate([
            'organization_name' => ['required', 'string', 'max:255'],
            'job_title' => ['required', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_current' => ['boolean'],
            'responsibilities' => ['nullable', 'string', 'max:2000'],
        ]);

        WorkExperience::create([
            'professional_profile_id' => $profile->id,
            'organization_name' => $this->organization_name,
            'job_title' => $this->job_title,
            'department' => $this->department ?: null,
            'start_date' => $this->start_date,
            'end_date' => $this->is_current ? null : $this->end_date,
            'is_current' => $this->is_current,
            'responsibilities' => $this->responsibilities ?: null,
        ]);

        $this->reset(['organization_name', 'job_title', 'department', 'start_date', 'end_date', 'is_current', 'responsibilities']);
        $this->dispatch('notify', message: 'Work experience added.');
    }

    public function deleteExperience(int $id): void
    {
        $profile = auth()->user()->professionalProfile()->firstOrFail();
        $profile->workExperiences()->where('id', $id)->delete();
        $this->dispatch('notify', message: 'Work experience removed.');
    }

    public function render(): View
    {
        $profile = auth()->user()->professionalProfile()->with(['licenses', 'educations', 'workExperiences'])->firstOrFail();

        return view('livewire.professional.credentials-manager', compact('profile'));
    }
}
