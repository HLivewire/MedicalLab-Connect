<?php

namespace App\Livewire\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\BlogPostStatus;
use App\Enums\ComplaintStatus;
use App\Enums\JobApprovalStatus;
use App\Enums\JobStatus;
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
        $profAgg = ProfessionalProfile::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN is_verified = 1 THEN 1 ELSE 0 END) as verified')
            ->first();

        $instAgg = Institution::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN verification_status = ? THEN 1 ELSE 0 END) as verified', [VerificationStatus::Verified->value])
            ->selectRaw('SUM(CASE WHEN verification_status = ? THEN 1 ELSE 0 END) as pending', [VerificationStatus::Pending->value])
            ->first();

        $jobAgg = JobVacancy::query()
            ->selectRaw(
                'SUM(CASE WHEN approval_status = ? AND status = ? AND application_deadline >= ? THEN 1 ELSE 0 END) as active',
                [JobApprovalStatus::Approved->value, JobStatus::Open->value, now()->toDateString()]
            )
            ->selectRaw('SUM(CASE WHEN approval_status = ? THEN 1 ELSE 0 END) as pending', [JobApprovalStatus::Pending->value])
            ->first();

        $appAgg = JobApplication::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as hired', [ApplicationStatus::Hired->value])
            ->selectRaw('SUM(CASE WHEN status IN (?, ?, ?) THEN 1 ELSE 0 END) as shortlisted', [
                ApplicationStatus::Shortlisted->value,
                ApplicationStatus::InterviewScheduled->value,
                ApplicationStatus::Offered->value,
            ])
            ->first();

        $licenseCounts = ProfessionalLicense::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $expiredProfileIds = ProfessionalLicense::query()
            ->where('status', LicenseStatus::Expired)
            ->distinct()
            ->pluck('professional_profile_id');

        $activeProfileIds = ProfessionalLicense::query()
            ->whereIn('professional_profile_id', $expiredProfileIds)
            ->where('status', LicenseStatus::Active)
            ->distinct()
            ->pluck('professional_profile_id');

        $currentlyExpiredProfileIds = $expiredProfileIds->diff($activeProfileIds);

        $renewalSubmittedCount = $currentlyExpiredProfileIds->isNotEmpty()
            ? ProfessionalLicense::query()
                ->whereIn('professional_profile_id', $currentlyExpiredProfileIds)
                ->where('status', LicenseStatus::PendingVerification)
                ->distinct('professional_profile_id')
                ->count('professional_profile_id')
            : 0;

        $renewalNotSubmittedCount = max(0, $currentlyExpiredProfileIds->count() - $renewalSubmittedCount);

        $kpis = [
            'professionals' => (int) ($profAgg->total ?? 0),
            'verified_professionals' => (int) ($profAgg->verified ?? 0),
            'institutions' => (int) ($instAgg->total ?? 0),
            'verified_institutions' => (int) ($instAgg->verified ?? 0),
            'active_vacancies' => (int) ($jobAgg->active ?? 0),
            'pending_vacancies' => (int) ($jobAgg->pending ?? 0),
            'total_applications' => (int) ($appAgg->total ?? 0),
            'hired_count' => (int) ($appAgg->hired ?? 0),
            'shortlisted_count' => (int) ($appAgg->shortlisted ?? 0),
            'pending_licenses' => (int) ($licenseCounts[LicenseStatus::PendingVerification->value] ?? 0),
            'expired_licenses' => (int) ($licenseCounts[LicenseStatus::Expired->value] ?? 0),
            'renewal_submitted' => $renewalSubmittedCount,
            'renewal_not_submitted' => $renewalNotSubmittedCount,
            'pending_institutions' => (int) ($instAgg->pending ?? 0),
            'pending_posts' => BlogPost::where('status', BlogPostStatus::PendingReview)->count(),
            'open_complaints' => Complaint::whereIn('status', [ComplaintStatus::Open, ComplaintStatus::Investigating])->count(),
        ];

        $licenseBreakdown = [
            ['Active', (int) ($licenseCounts[LicenseStatus::Active->value] ?? 0)],
            ['Pending', (int) ($licenseCounts[LicenseStatus::PendingVerification->value] ?? 0)],
            ['Expired', (int) ($licenseCounts[LicenseStatus::Expired->value] ?? 0)],
            ['Rejected', (int) ($licenseCounts[LicenseStatus::Rejected->value] ?? 0)],
        ];

        $windowStart = now()->subMonths(5)->startOfMonth();

        $regByMonth = User::query()
            ->where('created_at', '>=', $windowStart)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, COUNT(*) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $appByMonth = JobApplication::query()
            ->where('applied_at', '>=', $windowStart)
            ->selectRaw("DATE_FORMAT(applied_at, '%Y-%m') as ym, COUNT(*) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $months = [];
        $regSeries = [];
        $appSeries = [];
        for ($i = 5; $i >= 0; $i--) {
            $dt = now()->subMonths($i);
            $ym = $dt->format('Y-m');
            $months[] = $dt->format('M');
            $regSeries[] = (int) ($regByMonth[$ym] ?? 0);
            $appSeries[] = (int) ($appByMonth[$ym] ?? 0);
        }

        $verificationPct = $kpis['professionals'] > 0
            ? (int) round(($kpis['verified_professionals'] / $kpis['professionals']) * 100)
            : 0;

        $recentUsers = User::query()
            ->select(['id', 'name', 'email', 'role', 'status', 'created_at'])
            ->latest()
            ->take(6)
            ->get();

        $recentApplications = JobApplication::query()
            ->select(['id', 'job_vacancy_id', 'professional_profile_id', 'status', 'applied_at'])
            ->with([
                'jobVacancy:id,institution_id,title',
                'jobVacancy.institution:id,name',
                'professionalProfile:id,user_id',
                'professionalProfile.user:id,name',
            ])
            ->latest('applied_at')
            ->take(6)
            ->get();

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
