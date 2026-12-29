<?php

namespace App\Support;

use App\Enums\BlogPostStatus;
use App\Enums\CommentStatus;
use App\Enums\ComplaintStatus;
use App\Enums\JobApprovalStatus;
use App\Enums\LicenseStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\BlogComment;
use App\Models\BlogPost;
use App\Models\Complaint;
use App\Models\Institution;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\LoginAttempt;
use App\Models\ProfessionalLicense;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class DashboardPanel
{
    /**
     * Build the role-specific Phoenix sidebar navigation with live badges.
     *
     * @return list<array<string, mixed>>
     */
    public static function nav(User $user): array
    {
        return match ($user->role) {
            UserRole::Admin => self::adminNav(),
            UserRole::Employer => self::employerNav($user),
            default => self::professionalNav($user),
        };
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function adminNav(): array
    {
        $counts = Cache::remember('admin_nav_badges', 30, fn (): array => [
            'licenses' => ProfessionalLicense::where('status', LicenseStatus::PendingVerification)->count(),
            'institutions' => Institution::where('verification_status', VerificationStatus::Pending)->count(),
            'jobs' => JobVacancy::where('approval_status', JobApprovalStatus::Pending)->count(),
            'posts' => BlogPost::where('status', BlogPostStatus::PendingReview)->count(),
            'comments' => BlogComment::where('status', CommentStatus::Pending)->count(),
            'complaints' => Complaint::whereIn('status', [ComplaintStatus::Open, ComplaintStatus::Investigating])->count(),
            'lockouts' => LoginAttempt::where('locked_out', true)->where('attempted_at', '>=', now()->subDay())->count(),
        ]);

        return [
            ['section' => 'Overview'],
            ['key' => 'admin.dashboard', 'label' => 'Analytics Dashboard', 'icon' => 'home', 'url' => route('admin.dashboard')],
            ['key' => 'admin.reports', 'label' => 'Analytical Reports', 'icon' => 'bar', 'url' => route('admin.reports')],

            ['section' => 'Verification & Trust'],
            ['key' => 'admin.licenses', 'label' => 'Licence & Doc Verification', 'icon' => 'award', 'url' => route('admin.licenses'), 'badge' => $counts['licenses']],
            ['key' => 'admin.institutions', 'label' => 'Institutions Verification', 'icon' => 'building', 'url' => route('admin.institutions'), 'badge' => $counts['institutions']],

            ['section' => 'Marketplace & Content'],
            ['key' => 'admin.jobs', 'label' => 'Job Ad Approvals', 'icon' => 'briefcase', 'url' => route('admin.jobs'), 'badge' => $counts['jobs']],
            ['key' => 'admin.applications', 'label' => 'Applications Monitor', 'icon' => 'list', 'url' => route('admin.applications')],
            ['key' => 'admin.blog', 'label' => 'Blog & Comments', 'icon' => 'book', 'url' => route('admin.blog'), 'badge' => $counts['posts'] + $counts['comments']],
            ['key' => 'admin.complaints', 'label' => 'Complaints Desk', 'icon' => 'flag', 'url' => route('admin.complaints'), 'badge' => $counts['complaints']],

            ['section' => 'Administration'],
            ['key' => 'admin.users', 'label' => 'Users & Roles', 'icon' => 'users', 'url' => route('admin.users')],
            ['key' => 'admin.security', 'label' => 'Security & Sessions', 'icon' => 'lock', 'url' => route('admin.security'), 'badge' => $counts['lockouts']],
            ['key' => 'admin.audit', 'label' => 'Audit Logs', 'icon' => 'shield', 'url' => route('admin.audit')],
            ['key' => 'notifications', 'label' => 'Notifications', 'icon' => 'bell', 'url' => route('dashboard.notifications')],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function employerNav(User $user): array
    {
        $approved = $user->isAccountApproved();
        $institutionId = $approved ? $user->institution?->id : null;
        $newApps = $institutionId
            ? JobApplication::whereHas('jobVacancy', fn ($q) => $q->where('institution_id', $institutionId))
                ->where('status', 'submitted')
                ->count()
            : 0;

        return [
            ['section' => 'Employer Workspace'],
            ['key' => 'employer.dashboard', 'label' => 'Recruitment Overview', 'icon' => 'home', 'url' => route('employer.dashboard')],
            ['key' => 'employer.institution', 'label' => 'Institution & Verification', 'icon' => 'building', 'url' => route('employer.institution'), 'locked' => ! $approved],

            ['section' => 'Recruitment'],
            ['key' => 'employer.vacancies', 'label' => 'Job Vacancies', 'icon' => 'briefcase', 'url' => route('employer.vacancies'), 'locked' => ! $approved],
            ['key' => 'employer.applications', 'label' => 'Applications & Shortlist', 'icon' => 'inbox', 'url' => route('employer.applications'), 'badge' => $newApps, 'locked' => ! $approved],
            ['key' => 'employer.talent', 'label' => 'Search Lab Professionals', 'icon' => 'search', 'url' => route('employer.talent'), 'locked' => ! $approved],

            ['section' => 'Account'],
            ['key' => 'notifications', 'label' => 'Notifications', 'icon' => 'bell', 'url' => route('dashboard.notifications'), 'locked' => ! $approved],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function professionalNav(User $user): array
    {
        $approved = $user->isAccountApproved();
        $canRenew = ! $approved && $user->hasExpiredLicense();
        $appsCount = $approved ? ($user->professionalProfile?->jobApplications()->count() ?? 0) : 0;

        return [
            ['section' => 'My Workspace'],
            ['key' => 'professional.dashboard', 'label' => 'My Dashboard', 'icon' => 'home', 'url' => route('professional.dashboard')],
            ['key' => 'professional.profile', 'label' => 'Professional Profile', 'icon' => 'user', 'url' => route('professional.profile'), 'locked' => ! $approved],
            ['key' => 'professional.licenses', 'label' => $canRenew ? 'Renew Licence' : 'Licences & Credentials', 'icon' => 'award', 'url' => route('professional.licenses'), 'locked' => ! $approved && ! $canRenew],
            ['key' => 'professional.documents', 'label' => 'CVs & Certificates', 'icon' => 'file', 'url' => route('professional.documents'), 'locked' => ! $approved],

            ['section' => 'Career & Knowledge'],
            ['key' => 'professional.applications', 'label' => 'My Job Applications', 'icon' => 'briefcase', 'url' => route('professional.applications'), 'badge' => $appsCount, 'locked' => ! $approved],
            ['key' => 'jobs.index', 'label' => 'Browse Job Market', 'icon' => 'search', 'url' => route('jobs.index'), 'locked' => ! $approved],
            ['key' => 'professional.articles', 'label' => 'My Blog Articles', 'icon' => 'book', 'url' => route('professional.articles'), 'locked' => ! $approved],

            ['section' => 'Account'],
            ['key' => 'notifications', 'label' => 'Notifications', 'icon' => 'bell', 'url' => route('dashboard.notifications'), 'locked' => ! $approved],
        ];
    }
}
