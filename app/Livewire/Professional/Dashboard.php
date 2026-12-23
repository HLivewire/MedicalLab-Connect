<?php

namespace App\Livewire\Professional;

use App\Enums\LicenseStatus;
use App\Models\JobVacancy;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Professional Dashboard')]
class Dashboard extends Component
{
    public function render(): View
    {
        $user = auth()->user();
        $isApproved = $user->isAccountApproved();

        if (! $isApproved) {
            return view('livewire.professional.dashboard', [
                'isApproved' => false,
                'profile' => $user->professionalProfile,
                'applications' => collect(),
                'recommendedJobs' => collect(),
                'latestLicense' => null,
                'daysLeft' => null,
                'expiringSoon' => false,
                'stats' => [],
            ]);
        }

        $profile = $user->professionalProfile()->with(['region', 'latestLicense', 'specializations', 'skills'])->firstOrFail();

        $applications = $profile->jobApplications()->with(['jobVacancy.institution', 'jobVacancy.region'])->take(6)->get();
        $recommendedJobs = JobVacancy::query()
            ->select(['id', 'institution_id', 'region_id', 'specialization_id', 'title', 'slug', 'employment_type', 'application_deadline', 'created_at'])
            ->with(['institution:id,name', 'region:id,name', 'specialization:id,name'])
            ->published()
            ->latest()
            ->take(4)
            ->get();

        $latestLicense = $profile->latestLicense;
        $daysLeft = $latestLicense?->daysUntilExpiry();
        $expiringSoon = $latestLicense
            && $latestLicense->status === LicenseStatus::Active
            && $daysLeft !== null
            && $daysLeft <= 60;

        $stats = [
            'completeness' => $profile->completenessScore(),
            'applications' => $profile->jobApplications()->count(),
            'shortlisted' => $profile->jobApplications()->whereIn('status', ['shortlisted', 'interview_scheduled', 'offered', 'hired'])->count(),
            'documents' => $profile->documents()->count(),
            'articles' => $user->blogPosts()->count(),
        ];

        return view('livewire.professional.dashboard', compact('isApproved', 'profile', 'applications', 'recommendedJobs', 'latestLicense', 'daysLeft', 'expiringSoon', 'stats'));
    }
}
