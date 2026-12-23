<?php

namespace App\Livewire\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\BlogPostStatus;
use App\Enums\ComplaintStatus;
use App\Enums\JobApprovalStatus;
use App\Enums\LicenseStatus;
use App\Enums\VerificationStatus;
use App\Models\BlogPost;
use App\Models\Complaint;
use App\Models\Institution;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\ProfessionalLicense;
use App\Models\ProfessionalProfile;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Admin Analytics Dashboard')]
class Dashboard extends Component
{
    public function render(): View
    {
        $kpis = [
            'professionals' => ProfessionalProfile::count(),
            'verified_professionals' => ProfessionalProfile::where('is_verified', true)->count(),
            'institutions' => Institution::count(),
            'verified_institutions' => Institution::verified()->count(),
            'active_vacancies' => JobVacancy::published()->count(),
            'pending_vacancies' => JobVacancy::where('approval_status', JobApprovalStatus::Pending)->count(),
            'total_applications' => JobApplication::count(),
            'hired_count' => JobApplication::where('status', ApplicationStatus::Hired)->count(),
            'shortlisted_count' => JobApplication::whereIn('status', [ApplicationStatus::Shortlisted, ApplicationStatus::InterviewScheduled, ApplicationStatus::Offered])->count(),
            'pending_licenses' => ProfessionalLicense::where('status', LicenseStatus::PendingVerification)->count(),
            'pending_institutions' => Institution::where('verification_status', VerificationStatus::Pending)->count(),
            'pending_posts' => BlogPost::where('status', BlogPostStatus::PendingReview)->count(),
            'open_complaints' => Complaint::whereIn('status', [ComplaintStatus::Open, ComplaintStatus::Investigating])->count(),
        ];

        $licenseBreakdown = [
            ['Active', ProfessionalLicense::where('status', LicenseStatus::Active)->count()],
            ['Pending', ProfessionalLicense::where('status', LicenseStatus::PendingVerification)->count()],
            ['Expired', ProfessionalLicense::where('status', LicenseStatus::Expired)->count()],
            ['Rejected', ProfessionalLicense::where('status', LicenseStatus::Rejected)->count()],
        ];

        $months = [];
        $regSeries = [];
        $appSeries = [];
        for ($i = 5; $i >= 0; $i--) {
            $dt = now()->subMonths($i);
            $months[] = $dt->format('M');
            $regSeries[] = User::whereYear('created_at', $dt->year)->whereMonth('created_at', $dt->month)->count();
            $appSeries[] = JobApplication::whereYear('applied_at', $dt->year)->whereMonth('applied_at', $dt->month)->count();
        }

        $verificationPct = $kpis['professionals'] > 0
            ? (int) round(($kpis['verified_professionals'] / $kpis['professionals']) * 100)
            : 0;

        $recentUsers = User::latest()->take(6)->get();
        $recentApplications = JobApplication::with(['jobVacancy.institution', 'professionalProfile.user'])->latest('applied_at')->take(6)->get();

        return view('livewire.admin.dashboard', compact(
            'kpis',
            'licenseBreakdown',
            'months',
            'regSeries',
            'appSeries',
            'verificationPct',
            'recentUsers',
            'recentApplications'
        ));
    }
}
