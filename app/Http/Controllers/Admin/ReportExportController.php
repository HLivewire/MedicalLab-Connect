<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\LicenseStatus;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Institution;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\ProfessionalLicense;
use App\Models\ProfessionalProfile;
use App\Models\Region;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportController extends Controller
{
    /**
     * @return array{summary: array<string, int>, byRegion: Collection<int, Region>}
     */
    private function buildReportData(): array
    {
        $summary = [
            'Registered Lab Professionals' => ProfessionalProfile::count(),
            'Verified Lab Professionals' => ProfessionalProfile::where('is_verified', true)->count(),
            'Active HLPC Licences' => ProfessionalLicense::where('status', LicenseStatus::Active)->count(),
            'Expired Licences' => ProfessionalLicense::where('status', LicenseStatus::Expired)->count(),
            'Pending Licence Verifications' => ProfessionalLicense::where('status', LicenseStatus::PendingVerification)->count(),
            'Registered Institutions' => Institution::count(),
            'Verified Institutions' => Institution::where('verification_status', VerificationStatus::Verified)->count(),
            'Active Job Vacancies' => JobVacancy::published()->count(),
            'Total Job Applications' => JobApplication::count(),
            'Shortlisted Candidates' => JobApplication::where('status', ApplicationStatus::Shortlisted)->count(),
            'Confirmed Hires' => JobApplication::where('status', ApplicationStatus::Hired)->count(),
            'Published Knowledge Hub Articles' => BlogPost::published()->count(),
        ];

        $byRegion = Region::query()
            ->withCount(['professionalProfiles', 'institutions', 'jobVacancies'])
            ->havingRaw('professional_profiles_count > 0 OR institutions_count > 0 OR job_vacancies_count > 0')
            ->orderByDesc('professional_profiles_count')
            ->get();

        return compact('summary', 'byRegion');
    }

    public function exportCsv(): StreamedResponse
    {
        $data = $this->buildReportData();

        return response()->streamDownload(function () use ($data): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Clinical Lab Connect Tanzania — Platform Analytical Report', now()->format('Y-m-d H:i')]);
            fputcsv($out, []);
            fputcsv($out, ['Metric', 'Count']);
            foreach ($data['summary'] as $metric => $value) {
                fputcsv($out, [$metric, $value]);
            }
            fputcsv($out, []);
            fputcsv($out, ['Region', 'Professionals', 'Institutions', 'Vacancies']);
            foreach ($data['byRegion'] as $r) {
                fputcsv($out, [$r->name, $r->professional_profiles_count, $r->institutions_count, $r->job_vacancies_count]);
            }
            fclose($out);
        }, 'clinical-lab-connect-report-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function exportPdf(): Response
    {
        $data = $this->buildReportData();

        return Pdf::loadView('admin.reports-pdf', $data)
            ->download('clinical-lab-connect-report-'.now()->format('Y-m-d').'.pdf');
    }
}
