<?php

namespace App\Livewire\Professional;

use App\Enums\ApplicationStatus;
use App\Enums\AvailabilityStatus;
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
    public function setAvailability(string $status): void
    {
        $user = auth()->user();
        if (! $user->isAccountApproved()) {
            return;
        }

        if (! in_array($status, array_column(AvailabilityStatus::cases(), 'value'), true)) {
            return;
        }

        $profile = $user->professionalProfile()->firstOrFail();
        $enum = AvailabilityStatus::from($status);
        $profile->update(['availability_status' => $enum]);

        $this->dispatch('notify', message: 'Employment availability updated to '.$enum->label().'.');
    }

    public function render(): View
    {
        $user = auth()->user();
        $isApproved = $user->isAccountApproved();

        if (! $isApproved) {
            $profile = $user->professionalProfile;
            $hasExpiredLicense = $user->hasExpiredLicense();
            $hasPendingRenewal = $user->hasPendingLicenseRenewal();
            $expiredLicense = $hasExpiredLicense
                ? $profile?->licenses()->where('status', LicenseStatus::Expired)->latest('id')->first()
                : null;
            $pendingRenewal = $hasPendingRenewal
                ? $profile?->licenses()->where('status', LicenseStatus::PendingVerification)->latest('id')->first()
                : null;

            return view('livewire.professional.dashboard', [
                'isApproved' => false,
                'hasExpiredLicense' => $hasExpiredLicense,
                'hasPendingRenewal' => $hasPendingRenewal,
                'expiredLicense' => $expiredLicense,
                'pendingRenewal' => $pendingRenewal,
                'profile' => $profile,
                'applications' => collect(),
                'recommendedJobs' => collect(),
                'latestLicense' => null,
                'daysLeft' => null,
                'expiringSoon' => false,
                'stats' => [],
            ]);
        }

        $profile = $user->professionalProfile()->with(['region', 'latestLicense', 'specializations', 'skills'])->firstOrFail();

        $applications = $profile->jobApplications()
            ->with(['jobVacancy:id,institution_id,region_id,title,slug', 'jobVacancy.institution:id,name', 'jobVacancy.region:id,name'])
            ->latest('applied_at')
            ->take(6)
            ->get();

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

        $appAgg = $profile->jobApplications()
            ->reorder()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status IN (?, ?, ?, ?) THEN 1 ELSE 0 END) as active_pipeline', [
                ApplicationStatus::Shortlisted->value,
                ApplicationStatus::InterviewScheduled->value,
                ApplicationStatus::Offered->value,
                ApplicationStatus::Hired->value,
            ])
            ->first();

        $stats = [
            'completeness' => $profile->completenessScore(),
            'applications' => (int) ($appAgg->total ?? 0),
            'shortlisted' => (int) ($appAgg->active_pipeline ?? 0),
            'documents' => $profile->documents()->count(),
            'articles' => $user->blogPosts()->count(),
        ];

        return view('livewire.professional.dashboard', compact('isApproved', 'profile', 'applications', 'recommendedJobs', 'latestLicense', 'daysLeft', 'expiringSoon', 'stats'));
    }
}
