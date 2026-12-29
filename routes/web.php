<?php

use App\Http\Controllers\Admin\ReportExportController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\SecureDocumentDownloadController;
use App\Livewire\Admin\ApplicationsMonitor as AdminApplicationsMonitor;
use App\Livewire\Admin\AuditLogViewer as AdminAuditLogViewer;
use App\Livewire\Admin\BlogModeration as AdminBlogModeration;
use App\Livewire\Admin\ComplaintManager as AdminComplaintManager;
use App\Livewire\Admin\Dashboard as AdminDashboard;
use App\Livewire\Admin\InstitutionVerification as AdminInstitutionVerification;
use App\Livewire\Admin\JobModeration as AdminJobModeration;
use App\Livewire\Admin\LicenseVerification as AdminLicenseVerification;
use App\Livewire\Admin\ReportGenerator as AdminReportGenerator;
use App\Livewire\Admin\SecurityMonitor as AdminSecurityMonitor;
use App\Livewire\Admin\UserRoleManager as AdminUserRoleManager;
use App\Livewire\Auth\RegisterFlow;
use App\Livewire\Employer\ApplicationPipeline as EmployerApplicationPipeline;
use App\Livewire\Employer\Dashboard as EmployerDashboard;
use App\Livewire\Employer\InstitutionProfile as EmployerInstitutionProfile;
use App\Livewire\Employer\TalentSearch as EmployerTalentSearch;
use App\Livewire\Employer\VacancyManager as EmployerVacancyManager;
use App\Livewire\Front\BlogIndex;
use App\Livewire\Front\BlogShow;
use App\Livewire\Front\JobBoard;
use App\Livewire\Front\JobShow;
use App\Livewire\Front\ProfessionalDirectory;
use App\Livewire\Front\ProfessionalShow;
use App\Livewire\Professional\CredentialsManager as ProfessionalCredentialsManager;
use App\Livewire\Professional\Dashboard as ProfessionalDashboard;
use App\Livewire\Professional\DocumentsManager as ProfessionalDocumentsManager;
use App\Livewire\Professional\MyApplications as ProfessionalMyApplications;
use App\Livewire\Professional\MyArticles as ProfessionalMyArticles;
use App\Livewire\Professional\ProfileManager as ProfessionalProfileManager;
use App\Livewire\Shared\NotificationCenter;
use Illuminate\Support\Facades\Route;

// Public Website (UI/yourdoctor)
Route::get('/', [PublicSiteController::class, 'home'])->name('home');
Route::get('/specializations', [PublicSiteController::class, 'specializations'])->name('specializations.index');
Route::get('/institutions', [PublicSiteController::class, 'institutions'])->name('institutions.index');
Route::get('/contact', [PublicSiteController::class, 'contact'])->name('contact');
Route::post('/contact', [PublicSiteController::class, 'submitContact'])->middleware('throttle:10,1')->name('contact.submit');
Route::get('/privacy-policy', [PublicSiteController::class, 'privacy'])->name('privacy');
Route::get('/terms', [PublicSiteController::class, 'terms'])->name('terms');

// Public Job Marketplace, Professionals Directory & Blog (Livewire on UI/yourdoctor)
Route::get('/jobs', JobBoard::class)->name('jobs.index');
Route::get('/jobs/{slug}', JobShow::class)->name('jobs.show');
Route::get('/professionals', ProfessionalDirectory::class)->name('professionals.index');
Route::get('/professionals/{slug}', ProfessionalShow::class)->name('professionals.show');
Route::get('/blog', BlogIndex::class)->name('blog.index');
Route::get('/blog/{slug}', BlogShow::class)->name('blog.show');

// Authentication
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.post');
    Route::get('/register', RegisterFlow::class)->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.post');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Authenticated Shared Routes (Notifications & Protected Private Document Downloads)
Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', function () {
        return redirect()->route(auth()->user()->role->dashboardRoute());
    })->name('dashboard');

    Route::get('/dashboard/notifications', NotificationCenter::class)->middleware('approved')->name('dashboard.notifications');

    Route::get('/documents/professional/{document}', [SecureDocumentDownloadController::class, 'professionalDocument'])
        ->name('documents.professional.download');
    Route::get('/documents/institution/{document}', [SecureDocumentDownloadController::class, 'institutionDocument'])
        ->name('documents.institution.download');
    Route::get('/documents/license/{license}', [SecureDocumentDownloadController::class, 'licenseDocument'])
        ->name('documents.license.download');
});

// Medical Laboratory Professional Portal (NahauAfrica Phoenix Shell)
Route::middleware(['auth', 'role:professional'])
    ->prefix('professional')
    ->name('professional.')
    ->group(function (): void {
        Route::get('/dashboard', ProfessionalDashboard::class)->name('dashboard');
        Route::middleware('approved')->group(function (): void {
            Route::get('/profile', ProfessionalProfileManager::class)->name('profile');
            Route::get('/licenses', ProfessionalCredentialsManager::class)->name('licenses');
            Route::get('/documents', ProfessionalDocumentsManager::class)->name('documents');
            Route::get('/applications', ProfessionalMyApplications::class)->name('applications');
            Route::get('/articles', ProfessionalMyArticles::class)->name('articles');
        });
    });

// Employer (Hospital / Private Laboratory) Portal (NahauAfrica Phoenix Shell)
Route::middleware(['auth', 'role:employer'])
    ->prefix('employer')
    ->name('employer.')
    ->group(function (): void {
        Route::get('/dashboard', EmployerDashboard::class)->name('dashboard');
        Route::middleware('approved')->group(function (): void {
            Route::get('/institution', EmployerInstitutionProfile::class)->name('institution');
            Route::get('/vacancies', EmployerVacancyManager::class)->name('vacancies');
            Route::get('/applications', EmployerApplicationPipeline::class)->name('applications');
            Route::get('/talent', EmployerTalentSearch::class)->name('talent');
        });
    });

// Administrator Management Dashboard (NahauAfrica Phoenix Shell)
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/dashboard', AdminDashboard::class)->name('dashboard');
        Route::get('/licenses', AdminLicenseVerification::class)->name('licenses');
        Route::get('/institutions', AdminInstitutionVerification::class)->name('institutions');
        Route::get('/jobs', AdminJobModeration::class)->name('jobs');
        Route::get('/applications', AdminApplicationsMonitor::class)->name('applications');
        Route::get('/blog', AdminBlogModeration::class)->name('blog');
        Route::get('/complaints', AdminComplaintManager::class)->name('complaints');
        Route::get('/users', AdminUserRoleManager::class)->name('users');
        Route::get('/security', AdminSecurityMonitor::class)->name('security');
        Route::get('/audit-logs', AdminAuditLogViewer::class)->name('audit');
        Route::get('/reports', AdminReportGenerator::class)->name('reports');
        Route::get('/reports/csv', [ReportExportController::class, 'exportCsv'])->name('reports.csv');
        Route::get('/reports/pdf', [ReportExportController::class, 'exportPdf'])->name('reports.pdf');
    });
