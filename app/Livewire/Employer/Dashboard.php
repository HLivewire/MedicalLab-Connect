<?php

namespace App\Livewire\Employer;

use App\Enums\ApplicationStatus;
use App\Enums\JobStatus;
use App\Models\JobApplication;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Employer Recruitment Dashboard')]
class Dashboard extends Component
{
    public function render(): View
    {
        $user = auth()->user();
        $isApproved = $user->isAccountApproved();

        if (! $isApproved) {
            return view('livewire.employer.dashboard', [
                'isApproved' => false,
                'institution' => $user->institution,
                'stats' => [],
                'recentApplications' => collect(),
                'vacancies' => collect(),
                'licenseDaysLeft' => null,
                'licenseExpired' => false,
                'licenseExpiringSoon' => false,
            ]);
        }

        $institution = $user->institution()->with('region')->firstOrFail();

        $vacancyIds = $institution->jobVacancies()->pluck('id');

        $appAgg = $vacancyIds->isNotEmpty()
            ? JobApplication::query()
                ->whereIn('job_vacancy_id', $vacancyIds)
                ->selectRaw('COUNT(*) as total')
                ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending_review', [
                    ApplicationStatus::Submitted->value,
                ])
                ->selectRaw('SUM(CASE WHEN status IN (?, ?, ?) THEN 1 ELSE 0 END) as shortlisted', [
                    ApplicationStatus::Shortlisted->value,
                    ApplicationStatus::InterviewScheduled->value,
                    ApplicationStatus::Offered->value,
                ])
                ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as hired', [
                    ApplicationStatus::Hired->value,
                ])
                ->first()
            : null;

        $stats = [
            'active_vacancies' => $institution->jobVacancies()->where('status', JobStatus::Open)->count(),
            'total_applications' => (int) ($appAgg->total ?? 0),
            'pending_review' => (int) ($appAgg->pending_review ?? 0),
            'shortlisted' => (int) ($appAgg->shortlisted ?? 0),
            'hired' => (int) ($appAgg->hired ?? 0),
            'saved_talent' => $institution->shortlists()->count(),
        ];

        $licenseDaysLeft = $institution->license_expiry_date
            ? (int) now()->startOfDay()->diffInDays($institution->license_expiry_date->copy()->startOfDay(), false)
            : null;
        $licenseExpired = $licenseDaysLeft !== null && $licenseDaysLeft < 0;
        $licenseExpiringSoon = $licenseDaysLeft !== null && $licenseDaysLeft >= 0 && $licenseDaysLeft <= 60;

        $recentApplications = JobApplication::query()
            ->with(['jobVacancy:id,title', 'professionalProfile:id,user_id,slug', 'professionalProfile.user:id,name', 'professionalProfile.latestLicense'])
            ->whereIn('job_vacancy_id', $vacancyIds)
            ->latest('applied_at')
            ->take(6)
            ->get();

        $vacancies = $institution->jobVacancies()->withCount('applications')->latest()->take(5)->get();

        return view('livewire.employer.dashboard', compact(
            'isApproved',
            'institution',
            'stats',
            'recentApplications',
            'vacancies',
            'licenseDaysLeft',
            'licenseExpired',
            'licenseExpiringSoon'
        ));
    }
}
