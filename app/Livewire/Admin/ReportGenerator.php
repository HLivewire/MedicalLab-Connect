<?php

namespace App\Livewire\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\LicenseStatus;
use App\Enums\VerificationStatus;
use App\Models\BlogPost;
use App\Models\Institution;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\ProfessionalLicense;
use App\Models\ProfessionalProfile;
use App\Models\Region;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Analytical Reports')]
class ReportGenerator extends Component
{
    public function render(): View
    {
        $summary = [
            'total_professionals' => ProfessionalProfile::count(),
            'verified_professionals' => ProfessionalProfile::where('is_verified', true)->count(),
            'active_licenses' => ProfessionalLicense::where('status', LicenseStatus::Active)->count(),
            'expired_licenses' => ProfessionalLicense::where('status', LicenseStatus::Expired)->count(),
            'pending_licenses' => ProfessionalLicense::where('status', LicenseStatus::PendingVerification)->count(),
            'total_institutions' => Institution::count(),
            'verified_institutions' => Institution::where('verification_status', VerificationStatus::Verified)->count(),
            'active_vacancies' => JobVacancy::published()->count(),
            'total_vacancies' => JobVacancy::count(),
            'total_applications' => JobApplication::count(),
            'shortlisted' => JobApplication::where('status', ApplicationStatus::Shortlisted)->count(),
            'hired' => JobApplication::where('status', ApplicationStatus::Hired)->count(),
            'published_articles' => BlogPost::published()->count(),
        ];

        $byRegion = Region::query()
            ->withCount(['professionalProfiles', 'institutions', 'jobVacancies'])
            ->havingRaw('professional_profiles_count > 0 OR institutions_count > 0 OR job_vacancies_count > 0')
            ->orderByDesc('professional_profiles_count')
            ->get();

        return view('livewire.admin.report-generator', compact('summary', 'byRegion'));
    }
}
