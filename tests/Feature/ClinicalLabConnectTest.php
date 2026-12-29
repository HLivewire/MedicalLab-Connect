<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\ApplicationStatus;
use App\Enums\AvailabilityStatus;
use App\Enums\ComplaintStatus;
use App\Enums\DocumentType;
use App\Enums\EmploymentType;
use App\Enums\InstitutionType;
use App\Enums\JobApprovalStatus;
use App\Enums\JobStatus;
use App\Enums\LabCadre;
use App\Enums\LicenseStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Livewire\Admin\ComplaintManager;
use App\Livewire\Admin\InstitutionVerification;
use App\Livewire\Admin\JobModeration;
use App\Livewire\Admin\LicenseVerification;
use App\Livewire\Admin\SecurityMonitor;
use App\Livewire\Admin\UserRoleManager;
use App\Livewire\Auth\RegisterFlow;
use App\Livewire\Auth\SignInDrawer;
use App\Livewire\Employer\ApplicationPipeline;
use App\Livewire\Employer\Dashboard as EmployerDashboard;
use App\Livewire\Employer\InstitutionProfile;
use App\Livewire\Employer\TalentSearch;
use App\Livewire\Employer\VacancyManager;
use App\Livewire\Front\HomeVacancies;
use App\Livewire\Front\JobShow;
use App\Livewire\Professional\CredentialsManager;
use App\Livewire\Professional\Dashboard as ProfessionalDashboard;
use App\Livewire\Professional\DocumentsManager;
use App\Livewire\Professional\MyApplications;
use App\Mail\AccountVerificationDecisionMail;
use App\Mail\ComplaintResponseMail;
use App\Mail\PasswordResetCodeMail;
use App\Mail\VerificationCodeMail;
use App\Models\Complaint;
use App\Models\EmailVerificationCode;
use App\Models\Institution;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\LoginAttempt;
use App\Models\ProfessionalDocument;
use App\Models\ProfessionalLicense;
use App\Models\ProfessionalProfile;
use App\Models\Region;
use App\Models\User;
use App\Notifications\ApplicationStatusChangedNotification;
use App\Notifications\JobApplicationReceivedNotification;
use App\Notifications\LicenseExpiryReminderNotification;
use App\Notifications\VerificationStatusNotification;
use App\Services\LoginThrottleService;
use Database\Seeders\LabTaxonomiesSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\TanzaniaLocationsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ClinicalLabConnectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RolesAndPermissionsSeeder::class,
            TanzaniaLocationsSeeder::class,
            LabTaxonomiesSeeder::class,
        ]);
    }

    public function test_public_pages_render_with_yourdoctor_ui(): void
    {
        foreach (['/', '/jobs', '/professionals', '/specializations', '/institutions', '/blog', '/contact', '/privacy-policy', '/terms', '/register'] as $uri) {
            $response = $this->get($uri);
            $response->assertOk();
        }

        // FAQ and About Us removed
        $this->get('/about')->assertNotFound();
        $this->get('/faq')->assertNotFound();

        // /login redirects to home and triggers the right-side Sign-In drawer
        $this->get('/login')
            ->assertRedirect(route('home'))
            ->assertSessionHas('open_signin_drawer', true);

        $home = $this->get('/');
        $home->assertSee('logo-light.png')
            ->assertSee('Lab Specialist')
            ->assertSee('Job Opportunity')
            ->assertSee('Register as Lab Specialist')
            ->assertSee('hero-slide-1.webp')
            ->assertSee('about-lab-1.webp')
            ->assertSee('about-lab-2.webp')
            ->assertSee('id="signinDrawer"', false)
            ->assertSee('Forgot password?')
            ->assertDontSee('Portal Sign In')
            ->assertDontSee('tg-header__top')
            ->assertDontSee('footer__top-two')
            ->assertDontSee('HLPC Verified')
            ->assertDontSee('Active Licence');

        $this->get('/register')
            ->assertSee('signup-microscope.webp')
            ->assertSee('split-left-logo')
            ->assertSee('Lab Specialist')
            ->assertSee('Hospital / Private Lab')
            ->assertDontSee('(10 digits: 06 / 07)')
            ->assertDontSee('Already registered?');
    }

    public function test_three_step_register_otp_and_inline_login_for_lab_specialist(): void
    {
        Mail::fake();
        Storage::fake('local');

        $region = Region::firstOrFail();
        $capturedCode = null;

        // Invalid phone should fail validation (must be 10 digits starting with 06 or 07)
        Livewire::test(RegisterFlow::class)
            ->set('role', 'professional')
            ->set('first_name', 'Zainabu')
            ->set('last_name', 'Mwita')
            ->set('email', 'zainabu@lab.tz')
            ->set('phone', '0812345678')
            ->set('region_id', $region->id)
            ->set('gender', 'female')
            ->set('education_level', 'Degree')
            ->set('license_file', UploadedFile::fake()->create('license.pdf', 100, 'application/pdf'))
            ->set('education_certificate', UploadedFile::fake()->create('degree.pdf', 100, 'application/pdf'))
            ->set('start_dd', '01')
            ->set('start_mm', '01')
            ->set('start_yyyy', '2026')
            ->set('exp_dd', '31')
            ->set('exp_mm', '12')
            ->set('exp_yyyy', '2027')
            ->set('password', 'SecretPass123')
            ->set('password_confirmation', 'SecretPass123')
            ->call('register')
            ->assertHasErrors(['phone']);

        // Valid 07 phone registers, stores hashed OTP, sends branded email, transitions to verify step
        $component = Livewire::test(RegisterFlow::class)
            ->set('role', 'professional')
            ->set('first_name', 'Zainabu')
            ->set('last_name', 'Mwita')
            ->set('email', 'zainabu@lab.tz')
            ->set('phone', '0712345678')
            ->set('region_id', $region->id)
            ->set('gender', 'female')
            ->set('education_level', 'Degree')
            ->set('license_file', UploadedFile::fake()->create('license.pdf', 100, 'application/pdf'))
            ->set('education_certificate', UploadedFile::fake()->create('degree.pdf', 100, 'application/pdf'))
            ->set('start_dd', '01')
            ->set('start_mm', '01')
            ->set('start_yyyy', '2026')
            ->set('exp_dd', '31')
            ->set('exp_mm', '12')
            ->set('exp_yyyy', '2027')
            ->set('password', 'SecretPass123')
            ->set('password_confirmation', 'SecretPass123')
            ->call('register')
            ->assertHasNoErrors()
            ->assertSet('step', 'verify');

        Mail::assertSent(VerificationCodeMail::class, function (VerificationCodeMail $mail) use (&$capturedCode): bool {
            $capturedCode = $mail->code;

            return $mail->hasTo('zainabu@lab.tz') && strlen($mail->code) === 6;
        });

        $otpRecord = EmailVerificationCode::firstOrFail();
        $this->assertNotSame($capturedCode, $otpRecord->code_hash);
        $this->assertTrue(Hash::check($capturedCode, $otpRecord->code_hash));

        // Wrong OTP increments attempts
        $component->set('otpCode', '000000')->call('verifyOtp')->assertSet('step', 'verify');
        $this->assertSame(1, $otpRecord->fresh()->attempts);

        // Correct OTP verifies email & transitions to inline login with pre-filled email
        $component->set('otpCode', $capturedCode)
            ->call('verifyOtp')
            ->assertSet('step', 'login')
            ->assertSet('loginEmail', 'zainabu@lab.tz');

        $this->assertNotNull(User::where('email', 'zainabu@lab.tz')->firstOrFail()->email_verified_at);

        // Inline sign-in redirects Lab Specialist to professional dashboard
        $component->set('loginPassword', 'SecretPass123')
            ->call('signIn')
            ->assertRedirect(route('professional.dashboard'));
    }

    public function test_three_step_register_otp_and_inline_login_for_hospital(): void
    {
        Mail::fake();
        Storage::fake('local');

        $region = Region::firstOrFail();
        $capturedCode = null;

        $component = Livewire::test(RegisterFlow::class)
            ->call('switchRole', 'employer')
            ->set('institution_name', 'Mbeya Diagnostic Hospital')
            ->set('email', 'hr@mbeyalab.tz')
            ->set('phone', '0654321987')
            ->set('region_id', $region->id)
            ->set('institution_type', InstitutionType::PrivateHospital->value)
            ->set('tin_number', '104-882-331')
            ->set('license_file', UploadedFile::fake()->create('facility-license.pdf', 120, 'application/pdf'))
            ->set('start_dd', '10')
            ->set('start_mm', '02')
            ->set('start_yyyy', '2026')
            ->set('exp_dd', '10')
            ->set('exp_mm', '02')
            ->set('exp_yyyy', '2028')
            ->set('password', 'HospitalPass123')
            ->set('password_confirmation', 'HospitalPass123')
            ->call('register')
            ->assertHasNoErrors()
            ->assertSet('step', 'verify');

        $this->assertDatabaseHas('institutions', [
            'name' => 'Mbeya Diagnostic Hospital',
            'tin_number' => '104-882-331',
        ]);

        Mail::assertSent(VerificationCodeMail::class, function (VerificationCodeMail $mail) use (&$capturedCode): bool {
            $capturedCode = $mail->code;

            return $mail->hasTo('hr@mbeyalab.tz');
        });

        $component->set('otpCode', $capturedCode)
            ->call('verifyOtp')
            ->assertSet('step', 'login')
            ->set('loginPassword', 'HospitalPass123')
            ->call('signIn')
            ->assertRedirect(route('employer.dashboard'));
    }

    public function test_professional_registration_and_rbac_isolation(): void
    {
        $response = $this->post('/register', [
            'role' => 'professional',
            'gender' => 'female',
            'name' => 'Fatma Ally',
            'email' => 'fatma@lab.tz',
            'phone' => '+255712345678',
            'password' => 'SecretPass123',
            'password_confirmation' => 'SecretPass123',
        ]);

        $response->assertRedirect(route('professional.dashboard'));

        $this->assertDatabaseHas('users', ['email' => 'fatma@lab.tz', 'role' => 'professional']);
        $this->assertDatabaseHas('professional_profiles', ['is_public' => true, 'gender' => 'female']);

        $profile = ProfessionalProfile::firstOrFail();
        $this->assertStringContainsString('avatar-female.svg', $profile->avatarUrl());

        $this->get(route('professional.dashboard'))->assertOk()->assertSee('clc-admin.css');
        $this->get(route('employer.dashboard'))->assertForbidden();
        $this->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_home_vacancies_loads_nine_cards_then_appends_nine_more(): void
    {
        $employer = User::factory()->employer()->create();
        $inst = Institution::create([
            'user_id' => $employer->id,
            'name' => 'Test Lab TZ',
            'slug' => 'test-lab-tz',
            'institution_type' => InstitutionType::PrivateLaboratory,
            'verification_status' => VerificationStatus::Verified,
        ]);

        for ($i = 1; $i <= 20; $i++) {
            JobVacancy::create([
                'institution_id' => $inst->id,
                'title' => "Laboratory Technologist Position {$i}",
                'slug' => "lab-tech-position-{$i}",
                'employment_type' => EmploymentType::FullTime,
                'description' => 'Clinical diagnostics bench role in Tanzania.',
                'requirements' => 'Diploma in Medical Laboratory Sciences.',
                'salary_min' => 1500000,
                'salary_max' => 2500000,
                'show_salary' => true,
                'application_deadline' => now()->addDays(20),
                'approval_status' => JobApprovalStatus::Approved,
                'status' => JobStatus::Open,
            ]);
        }

        Livewire::test(HomeVacancies::class)
            ->assertViewHas('jobs', fn ($jobs) => $jobs->count() === 9)
            ->assertViewHas('hasMore', true)
            ->assertSee('More')
            ->assertDontSee('Opening Vacancy')
            ->assertDontSee('TZS 1,500,000')
            ->call('loadMore')
            ->assertViewHas('jobs', fn ($jobs) => $jobs->count() === 18)
            ->assertViewHas('hasMore', true)
            ->call('loadMore')
            ->assertViewHas('jobs', fn ($jobs) => $jobs->count() === 20)
            ->assertViewHas('hasMore', false);
    }

    public function test_employer_registration_and_rbac_isolation(): void
    {
        $response = $this->post('/register', [
            'role' => 'employer',
            'name' => 'Dr. Kelvin Mushi',
            'email' => 'kelvin@arushalab.tz',
            'phone' => '+255754321000',
            'institution_name' => 'Arusha Medical Diagnostics',
            'institution_type' => InstitutionType::PrivateLaboratory->value,
            'password' => 'SecretPass123',
            'password_confirmation' => 'SecretPass123',
        ]);

        $response->assertRedirect(route('employer.dashboard'));
        $this->assertDatabaseHas('institutions', ['name' => 'Arusha Medical Diagnostics', 'verification_status' => 'pending']);

        $this->get(route('employer.dashboard'))->assertOk()->assertSee('clc-admin.css');
        $this->get(route('professional.dashboard'))->assertForbidden();
        $this->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_end_to_end_verification_and_recruitment_flow(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create(['status' => AccountStatus::Active]);
        $admin->assignRole('admin');

        $employerUser = User::factory()->employer()->create();
        $employerUser->assignRole('employer');
        $institution = Institution::create([
            'user_id' => $employerUser->id,
            'name' => 'Dodoma Referral Diagnostics',
            'slug' => 'dodoma-referral-diagnostics',
            'institution_type' => InstitutionType::PrivateHospital,
            'verification_status' => VerificationStatus::Pending,
        ]);

        $proUser = User::factory()->professional()->create();
        $proUser->assignRole('professional');
        $profile = ProfessionalProfile::create([
            'user_id' => $proUser->id,
            'slug' => 'salim-mohamed',
            'is_public' => true,
            'is_verified' => false,
        ]);
        $license = ProfessionalLicense::create([
            'professional_profile_id' => $profile->id,
            'registration_number' => 'HLPC-TEST-9910',
            'issue_date' => now()->subMonth(),
            'expiry_date' => now()->addYear(),
            'status' => LicenseStatus::PendingVerification,
        ]);

        // 1. Admin verifies Institution & Licence
        $this->actingAs($admin);
        Livewire::test(InstitutionVerification::class)->call('approve', $institution->id);
        Livewire::test(LicenseVerification::class)->call('approveLicense', $license->id);

        $this->assertSame(VerificationStatus::Verified, $institution->fresh()->verification_status);
        $this->assertSame(LicenseStatus::Active, $license->fresh()->status);
        $this->assertTrue($profile->fresh()->is_verified);

        Notification::assertSentTo($employerUser, VerificationStatusNotification::class);
        Notification::assertSentTo($proUser, VerificationStatusNotification::class);

        // 2. Employer posts vacancy & Admin approves it
        $vacancy = JobVacancy::create([
            'institution_id' => $institution->id,
            'title' => 'Senior Clinical Chemistry Scientist',
            'slug' => 'senior-clinical-chemistry-scientist',
            'employment_type' => EmploymentType::FullTime,
            'description' => 'Manage automated clinical chemistry operations and quality control.',
            'requirements' => 'BSc Medical Laboratory Sciences and active HLPC licence.',
            'application_deadline' => now()->addDays(20),
            'approval_status' => JobApprovalStatus::Pending,
            'status' => JobStatus::Open,
        ]);

        Livewire::test(JobModeration::class)->call('approve', $vacancy->id);
        $this->assertSame(JobApprovalStatus::Approved, $vacancy->fresh()->approval_status);

        // 3. Professional applies via JobShow
        $this->actingAs($proUser);
        Livewire::test(JobShow::class, ['slug' => $vacancy->slug])
            ->set('cover_letter', 'I have extensive clinical chemistry and ISO 15189 experience across Tanzanian hospitals.')
            ->call('apply')
            ->assertHasNoErrors();

        $application = JobApplication::firstOrFail();
        $this->assertSame(ApplicationStatus::Submitted, $application->status);
        Notification::assertSentTo($employerUser, JobApplicationReceivedNotification::class);

        // 4. Employer shortlists candidate
        $this->actingAs($employerUser);
        Livewire::test(ApplicationPipeline::class)
            ->call('openStatusModal', $application->id)
            ->set('newStatus', ApplicationStatus::Shortlisted->value)
            ->set('statusNote', 'Invited for technical laboratory interview.')
            ->call('updateStatus');

        $this->assertSame(ApplicationStatus::Shortlisted, $application->fresh()->status);
        Notification::assertSentTo($proUser, ApplicationStatusChangedNotification::class);
    }

    public function test_private_document_download_enforces_policy(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('private/professional-docs/test-cv.pdf', 'PDF-DATA');

        $owner = User::factory()->professional()->create();
        $owner->assignRole('professional');
        $profile = ProfessionalProfile::create(['user_id' => $owner->id, 'slug' => 'owner-pro']);

        $doc = ProfessionalDocument::create([
            'professional_profile_id' => $profile->id,
            'type' => DocumentType::Cv,
            'title' => 'My Private CV',
            'original_name' => 'cv.pdf',
            'disk' => 'local',
            'file_path' => 'private/professional-docs/test-cv.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 8,
            'verification_status' => VerificationStatus::Pending,
        ]);

        $stranger = User::factory()->professional()->create();
        $stranger->assignRole('professional');

        $admin = User::factory()->admin()->create();
        $admin->assignRole('admin');

        $this->actingAs($stranger)->get(route('documents.professional.download', $doc))->assertForbidden();
        $this->actingAs($owner)->get(route('documents.professional.download', $doc))->assertOk();
        $this->actingAs($admin)->get(route('documents.professional.download', $doc))->assertOk();
    }

    public function test_license_expiry_command_expires_past_due_and_reminds_upcoming(): void
    {
        Notification::fake();

        $u1 = User::factory()->professional()->create();
        $p1 = ProfessionalProfile::create(['user_id' => $u1->id, 'slug' => 'expiring-user', 'is_verified' => true]);
        $upcoming = ProfessionalLicense::create([
            'professional_profile_id' => $p1->id,
            'registration_number' => 'HLPC-REM-01',
            'issue_date' => now()->subMonths(11),
            'expiry_date' => now()->addDays(20),
            'status' => LicenseStatus::Active,
        ]);

        $u2 = User::factory()->professional()->create();
        $p2 = ProfessionalProfile::create(['user_id' => $u2->id, 'slug' => 'expired-user', 'is_verified' => true]);
        $pastDue = ProfessionalLicense::create([
            'professional_profile_id' => $p2->id,
            'registration_number' => 'HLPC-EXP-02',
            'issue_date' => now()->subYear(),
            'expiry_date' => now()->subDays(2),
            'status' => LicenseStatus::Active,
        ]);

        $this->artisan('licenses:check-expiry')->assertExitCode(0);

        $this->assertSame(LicenseStatus::Expired, $pastDue->fresh()->status);
        $this->assertFalse($p2->fresh()->is_verified);
        $this->assertSame(30, $upcoming->fresh()->last_reminder_days);

        Notification::assertSentTo($u1, LicenseExpiryReminderNotification::class);
        Notification::assertSentTo($u2, LicenseExpiryReminderNotification::class);
    }

    public function test_admin_dashboard_and_report_exports_work(): void
    {
        $admin = User::factory()->admin()->create(['role' => UserRole::Admin]);
        $admin->assignRole('admin');

        $this->actingAs($admin);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('clc-admin.css');
        $this->get(route('admin.reports'))->assertOk();
        $this->get(route('admin.reports.csv'))->assertOk();
        $this->get(route('admin.reports.pdf'))->assertOk();
    }

    public function test_signin_drawer_forgot_password_otp_reset_and_autofill_login(): void
    {
        Mail::fake();

        $user = User::factory()->professional()->create([
            'email' => 'reset.specialist@gmail.com',
            'password' => Hash::make('OldPassword123'),
        ]);
        ProfessionalProfile::create(['user_id' => $user->id, 'slug' => 'reset-specialist']);

        $capturedCode = null;

        $component = Livewire::test(SignInDrawer::class)
            ->assertSet('step', 'login')
            ->call('goToForgot')
            ->assertSet('step', 'forgot_email')
            // Unknown email rejected
            ->set('resetEmail', 'unknown@example.com')
            ->call('sendResetCode')
            ->assertSet('step', 'forgot_email')
            ->assertSee('could not find an account')
            // Registered email sends hashed 6-digit OTP
            ->set('resetEmail', 'reset.specialist@gmail.com')
            ->call('sendResetCode')
            ->assertSet('step', 'forgot_otp');

        Mail::assertSent(PasswordResetCodeMail::class, function (PasswordResetCodeMail $mail) use (&$capturedCode): bool {
            $capturedCode = $mail->code;

            return $mail->hasTo('reset.specialist@gmail.com') && preg_match('/^\d{6}$/', $mail->code) === 1;
        });

        $this->assertNotNull($capturedCode);

        $codeRow = EmailVerificationCode::where('user_id', $user->id)
            ->where('purpose', EmailVerificationCode::PURPOSE_PASSWORD_RESET)
            ->firstOrFail();

        $this->assertNotSame($capturedCode, $codeRow->code_hash);
        $this->assertTrue(Hash::check($capturedCode, $codeRow->code_hash));

        // Wrong OTP increments attempts and stays on forgot_otp
        $component->set('resetOtpCode', '000000')
            ->call('verifyResetCode')
            ->assertSet('step', 'forgot_otp');
        $this->assertSame(1, $codeRow->fresh()->attempts);

        // Correct OTP transitions to password reset form
        $component->set('resetOtpCode', $capturedCode)
            ->call('verifyResetCode')
            ->assertSet('step', 'forgot_reset')
            ->assertSet('otpVerified', true);

        // Mismatched passwords fail validation
        $component->set('newPassword', 'NewStrongPass99!')
            ->set('newPasswordConfirmation', 'DifferentPass99!')
            ->call('resetPassword')
            ->assertHasErrors(['newPassword'])
            ->assertSet('step', 'forgot_reset');

        // Matching passwords update user, auto-fill email, and return to login form
        $component->set('newPassword', 'NewStrongPass99!')
            ->set('newPasswordConfirmation', 'NewStrongPass99!')
            ->call('resetPassword')
            ->assertHasNoErrors()
            ->assertSet('step', 'login')
            ->assertSet('email', 'reset.specialist@gmail.com')
            ->assertSee('Password reset successfully');

        $this->assertTrue(Hash::check('NewStrongPass99!', $user->fresh()->password));

        // User signs in immediately with auto-filled email and new password
        $component->set('password', 'NewStrongPass99!')
            ->call('signIn')
            ->assertRedirect(route('professional.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_rate_limiting_blocks_after_five_failures_for_fifteen_minutes_and_resets_on_success(): void
    {
        $user = User::factory()->professional()->create([
            'email' => 'throttle.test@clinicallab.tz',
            'password' => Hash::make('CorrectPass123!'),
            'status' => AccountStatus::Active,
        ]);
        $user->assignRole('professional');
        ProfessionalProfile::create(['user_id' => $user->id, 'slug' => 'throttle-test', 'is_verified' => true]);

        // 4 failed attempts leave 1 attempt remaining
        for ($i = 1; $i <= 4; $i++) {
            $this->post('/login', [
                'email' => 'throttle.test@clinicallab.tz',
                'password' => 'WrongPassword',
            ])->assertSessionHasErrors('email');
        }

        $this->assertSame(4, LoginAttempt::where('email', 'throttle.test@clinicallab.tz')->where('successful', false)->count());

        // 5th consecutive failed attempt triggers 15-minute lockout
        $fifth = $this->post('/login', [
            'email' => 'throttle.test@clinicallab.tz',
            'password' => 'WrongPassword',
        ]);
        $fifth->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many failed login attempts', session('errors')->first('email'));

        // Even correct password is blocked during lockout period (account is NOT permanently suspended)
        $blocked = $this->post('/login', [
            'email' => 'throttle.test@clinicallab.tz',
            'password' => 'CorrectPass123!',
        ]);
        $blocked->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertSame(AccountStatus::Active, $user->fresh()->status);

        // Travel 15 minutes + 1 second forward -> lockout expires and login succeeds & resets counter
        $this->travel(15)->minutes();
        $this->travel(1)->seconds();

        $this->post('/login', [
            'email' => 'throttle.test@clinicallab.tz',
            'password' => 'CorrectPass123!',
        ])->assertRedirect(route('professional.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('login_attempts', [
            'email' => 'throttle.test@clinicallab.tz',
            'successful' => true,
            'locked_out' => false,
        ]);
    }

    public function test_session_inactivity_timeout_logs_user_out_cleanly(): void
    {
        $user = User::factory()->professional()->create([
            'status' => AccountStatus::Active,
        ]);
        $user->assignRole('professional');
        ProfessionalProfile::create(['user_id' => $user->id, 'slug' => 'session-test', 'is_verified' => true]);

        $expiredTimestamp = now()->subMinutes((int) config('session.lifetime', 120) + 5)->timestamp;

        $this->actingAs($user)
            ->withSession(['last_activity_at' => $expiredTimestamp])
            ->get(route('professional.dashboard'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('open_signin_drawer', true)
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_newly_registered_dashboards_remain_dormant_until_documents_approved(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create(['status' => AccountStatus::Active]);
        $admin->assignRole('admin');

        $proUser = User::factory()->professional()->create(['status' => AccountStatus::Pending]);
        $proUser->assignRole('professional');
        $profile = ProfessionalProfile::create(['user_id' => $proUser->id, 'slug' => 'pending-pro', 'is_verified' => false]);
        $license = ProfessionalLicense::create([
            'professional_profile_id' => $profile->id,
            'registration_number' => 'HLPC-PEND-77',
            'issue_date' => now()->subMonth(),
            'expiry_date' => now()->addYear(),
            'status' => LicenseStatus::PendingVerification,
        ]);

        // Dormant Lab Specialist sees pending approval screen without naming who approves, and cannot access sub-pages
        $this->actingAs($proUser);
        $this->get(route('professional.dashboard'))
            ->assertOk()
            ->assertSee('Your Account is Currently Pending Approval')
            ->assertSee('wait for approval of your uploaded documents')
            ->assertDontSee('administrator')
            ->assertDontSee('Browse Lab Jobs');

        $this->get(route('professional.profile'))->assertRedirect(route('professional.dashboard'));
        $this->get(route('professional.documents'))->assertRedirect(route('professional.dashboard'));

        // Once admin approves uploaded licence/documents, full dashboard unlocks automatically
        $this->actingAs($admin);
        Livewire::test(LicenseVerification::class)->call('approveLicense', $license->id);

        $this->actingAs($proUser->fresh());
        $this->get(route('professional.dashboard'))
            ->assertOk()
            ->assertSee('Browse Lab Jobs')
            ->assertDontSee('Your Account is Currently Pending Approval');
        $this->get(route('professional.profile'))->assertOk();
    }

    public function test_admin_phase_one_fixes_preview_grouping_and_role_safeguards(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create(['status' => AccountStatus::Active]);
        $admin->assignRole('admin');

        $pendingPro = User::factory()->professional()->create([
            'name' => 'Alpha Specialist',
            'email' => 'alpha.match@lab.tz',
            'status' => AccountStatus::Pending,
        ]);
        $pendingPro->assignRole('professional');
        $profile = ProfessionalProfile::create([
            'user_id' => $pendingPro->id,
            'slug' => 'alpha-specialist',
            'highest_qualification' => 'Degree in Medical Laboratory Sciences',
            'is_verified' => false,
        ]);

        Storage::disk('local')->put('private/licenses/test-lic.pdf', '%PDF-1.4 fake');
        $license = ProfessionalLicense::create([
            'professional_profile_id' => $profile->id,
            'registration_number' => 'HLPC-PREV-100',
            'issue_date' => now()->subMonths(2),
            'expiry_date' => now()->addYear(),
            'status' => LicenseStatus::PendingVerification,
            'document_path' => 'private/licenses/test-lic.pdf',
        ]);

        $employer = User::factory()->employer()->create([
            'name' => 'Alpha Hospital Admin',
            'email' => 'alpha.match.emp@hosp.tz',
            'status' => AccountStatus::Pending,
        ]);
        $employer->assignRole('employer');
        $inst = Institution::create([
            'user_id' => $employer->id,
            'name' => 'Alpha Diagnostics Lab',
            'slug' => 'alpha-diagnostics-lab',
            'institution_type' => InstitutionType::PrivateLaboratory,
            'tin_number' => '998-877-665',
            'license_start_date' => now()->subMonth(),
            'license_expiry_date' => now()->addYear(),
            'contact_email' => 'alpha.match.emp@hosp.tz',
            'verification_status' => VerificationStatus::Pending,
        ]);

        // 1. Inline preview authorized for admin and blocked for unrelated user
        $this->actingAs($employer)
            ->get(route('documents.license.download', ['license' => $license, 'inline' => 1]))
            ->assertForbidden();

        $this->actingAs($admin);
        $previewResp = $this->get(route('documents.license.download', ['license' => $license, 'inline' => 1]));
        $previewResp->assertOk();
        $this->assertStringContainsString('inline', (string) $previewResp->headers->get('Content-Disposition'));

        // 2. LicenseVerification displays qualification, dates & opens inline preview
        Livewire::test(LicenseVerification::class)
            ->assertSee('Degree in Medical Laboratory Sciences')
            ->assertSee('HLPC-PREV-100')
            ->call('previewLicense', $license->id)
            ->assertSet('previewIsImage', false)
            ->assertSee('Private encrypted document preview');

        // 3. InstitutionVerification displays TIN number & licence dates
        Livewire::test(InstitutionVerification::class)
            ->assertSee('998-877-665')
            ->assertSee('Alpha Diagnostics Lab');

        // 4. UserRoleManager search + roleFilter properly grouped (does not leak employer when filtering professional)
        Livewire::test(UserRoleManager::class)
            ->set('search', 'alpha.match')
            ->set('roleFilter', UserRole::Professional->value)
            ->assertSee('Alpha Specialist')
            ->assertDontSee('Alpha Hospital Admin');

        // 5. Suspending then reactivating an unverified Pending user restores Pending (never Active bypass)
        Livewire::test(UserRoleManager::class)
            ->call('toggleAccountStatus', $pendingPro->id)
            ->call('toggleAccountStatus', $pendingPro->id);
        $this->assertSame(AccountStatus::Pending, $pendingPro->fresh()->status);

        // 6. Changing user role from Professional -> Employer auto-provisions Institution (no 404 on login)
        Livewire::test(UserRoleManager::class)
            ->call('changeUserRole', $pendingPro->id, UserRole::Employer->value);
        $this->assertNotNull($pendingPro->fresh()->institution);
    }

    public function test_admin_phase_two_security_monitor_and_email_notifications(): void
    {
        Mail::fake();
        Notification::fake();

        $admin = User::factory()->admin()->create(['status' => AccountStatus::Active]);
        $admin->assignRole('admin');

        $victim = User::factory()->professional()->create([
            'email' => 'locked.specialist@gmail.com',
            'password' => Hash::make('SecretPass123!'),
            'status' => AccountStatus::Pending,
        ]);
        $victim->assignRole('professional');
        $profile = ProfessionalProfile::create(['user_id' => $victim->id, 'slug' => 'locked-specialist', 'is_verified' => false]);
        $license = ProfessionalLicense::create([
            'professional_profile_id' => $profile->id,
            'registration_number' => 'HLPC-MAIL-202',
            'issue_date' => now()->subMonth(),
            'expiry_date' => now()->addYear(),
            'status' => LicenseStatus::PendingVerification,
        ]);

        // 1. Trigger 5 failed attempts to lock out victim
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'locked.specialist@gmail.com',
                'password' => 'WrongPass',
            ]);
        }

        $throttle = app(LoginThrottleService::class);
        $this->assertTrue($throttle->tooManyAttempts('locked.specialist@gmail.com', '127.0.0.1'));

        // Non-admin cannot access /admin/security
        $this->actingAs($victim)->get(route('admin.security'))->assertForbidden();

        // 2. Admin visits /admin/security and clears lockout with one click
        $this->actingAs($admin);
        $this->get(route('admin.security'))
            ->assertOk()
            ->assertSee('locked.specialist@gmail.com')
            ->assertSee('Clear Lockout');

        Livewire::test(SecurityMonitor::class)
            ->call('clearLockout', 'locked.specialist@gmail.com', '127.0.0.1');

        $this->assertFalse($throttle->tooManyAttempts('locked.specialist@gmail.com', '127.0.0.1'));

        // 3. Admin force-logs out another user's database session
        DB::table('sessions')->insert([
            'id' => 'test-victim-session-123',
            'user_id' => $victim->id,
            'ip_address' => '196.45.10.22',
            'user_agent' => 'Mozilla/5.0 Chrome',
            'payload' => base64_encode('a:0:{}'),
            'last_activity' => now()->timestamp,
        ]);

        Livewire::test(SecurityMonitor::class)
            ->set('tab', 'sessions')
            ->assertSee('locked.specialist@gmail.com')
            ->call('revokeSession', 'test-victim-session-123');

        $this->assertDatabaseMissing('sessions', ['id' => 'test-victim-session-123']);

        // 4. Resolving a guest complaint sends ComplaintResponseMail to reporter_email
        $guestComplaint = Complaint::create([
            'reporter_id' => null,
            'reporter_name' => 'Juma Guest',
            'reporter_email' => 'juma.guest@gmail.com',
            'subject_type' => 'general',
            'category' => 'Account Support',
            'title' => 'Cannot upload my certificate',
            'description' => 'Need help uploading PDF scan.',
            'status' => ComplaintStatus::Open,
        ]);

        Livewire::test(ComplaintManager::class)
            ->call('openModal', $guestComplaint->id)
            ->set('status', ComplaintStatus::Resolved->value)
            ->set('resolution_notes', 'Please ensure the PDF file is under 5MB and try again.')
            ->call('saveResolution');

        Mail::assertSent(ComplaintResponseMail::class, function (ComplaintResponseMail $mail): bool {
            return $mail->hasTo('juma.guest@gmail.com')
                && $mail->statusLabel === 'Resolved'
                && str_contains((string) $mail->resolutionNotes, 'under 5MB');
        });

        // 5. Approving specialist licence sends AccountVerificationDecisionMail
        Livewire::test(LicenseVerification::class)->call('approveLicense', $license->id);

        Mail::assertSent(AccountVerificationDecisionMail::class, function (AccountVerificationDecisionMail $mail): bool {
            return $mail->hasTo('locked.specialist@gmail.com') && $mail->approved === true;
        });
    }

    public function test_professional_and_employer_portal_refinements(): void
    {
        Storage::fake('local');
        Notification::fake();

        $region = Region::firstOrFail();

        // Approved Lab Specialist
        $proUser = User::factory()->professional()->create(['status' => AccountStatus::Active]);
        $proUser->assignRole('professional');
        $profile = ProfessionalProfile::create([
            'user_id' => $proUser->id,
            'slug' => 'refined-specialist',
            'cadre' => LabCadre::Scientist,
            'availability_status' => AvailabilityStatus::Available,
            'region_id' => $region->id,
            'is_public' => true,
            'is_verified' => true,
        ]);

        Storage::disk('local')->put('private/professional-docs/cv-refined.pdf', '%PDF-1.4 cv');
        $cvDoc = ProfessionalDocument::create([
            'professional_profile_id' => $profile->id,
            'type' => DocumentType::Cv,
            'title' => 'Refined Specialist CV 2026',
            'original_name' => 'cv-refined.pdf',
            'disk' => 'local',
            'file_path' => 'private/professional-docs/cv-refined.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'verification_status' => VerificationStatus::Verified,
        ]);

        // Approved Employer with licence expiring in 20 days
        $empUser = User::factory()->employer()->create(['status' => AccountStatus::Active]);
        $empUser->assignRole('employer');
        $inst = Institution::create([
            'user_id' => $empUser->id,
            'name' => 'Mbeya Clinical Lab',
            'slug' => 'mbeya-clinical-lab',
            'institution_type' => InstitutionType::PrivateLaboratory,
            'tin_number' => '555-666-777',
            'license_start_date' => now()->subMonths(11),
            'license_expiry_date' => now()->addDays(20),
            'region_id' => $region->id,
            'address' => 'Mbeya Town',
            'contact_email' => $empUser->email,
            'contact_phone' => '0712345678',
            'description' => 'Full diagnostic laboratory services in Southern Highlands.',
            'verification_status' => VerificationStatus::Verified,
        ]);

        $rejectedVacancy = JobVacancy::create([
            'institution_id' => $inst->id,
            'title' => 'Senior Microbiology Scientist',
            'slug' => 'senior-microbiology-scientist',
            'employment_type' => EmploymentType::FullTime,
            'region_id' => $region->id,
            'description' => 'Manage bacteriology and PCR diagnostic workflows across benches.',
            'requirements' => 'BSc Medical Laboratory Sciences and active HLPC licence.',
            'application_deadline' => now()->addDays(15),
            'approval_status' => JobApprovalStatus::Rejected,
            'rejection_reason' => 'Please clarify shift schedule.',
            'status' => JobStatus::Open,
        ]);

        $application = JobApplication::create([
            'job_vacancy_id' => $rejectedVacancy->id,
            'professional_profile_id' => $profile->id,
            'cv_document_id' => $cvDoc->id,
            'cover_letter' => 'I bring 6 years of ISO 15189 clinical microbiology experience.',
            'employer_notes' => 'Strong bench skills — invite for panel interview.',
            'status' => ApplicationStatus::Shortlisted,
            'applied_at' => now(),
        ]);

        // 1. Lab Specialist quick availability toggle + inline CV preview + application timeline modal
        $this->actingAs($proUser);
        Livewire::test(ProfessionalDashboard::class)
            ->call('setAvailability', AvailabilityStatus::OpenToOffers->value);
        $this->assertSame(AvailabilityStatus::OpenToOffers, $profile->fresh()->availability_status);

        Livewire::test(DocumentsManager::class)
            ->call('previewDocument', $cvDoc->id)
            ->assertSet('previewIsImage', false)
            ->assertSee('Private encrypted document preview');

        Livewire::test(MyApplications::class)
            ->set('search', 'Mbeya')
            ->assertSee('Senior Microbiology Scientist')
            ->call('viewDetails', $application->id)
            ->assertSee('ISO 15189 clinical microbiology experience')
            ->assertSee('invite for panel interview');

        // 2. Employer dashboard shows TIN & 20-day licence expiry reminder
        $this->actingAs($empUser);
        Livewire::test(EmployerDashboard::class)
            ->assertSee('555-666-777')
            ->assertSee('Operating Licence Expiry Reminder');

        // 3. Employer InstitutionProfile saves updated TIN & licence dates
        Livewire::test(InstitutionProfile::class)
            ->set('tin_number', '888-999-111')
            ->set('license_start_date', now()->format('Y-m-d'))
            ->set('license_expiry_date', now()->addYear()->format('Y-m-d'))
            ->call('saveProfile')
            ->assertHasNoErrors();
        $this->assertSame('888-999-111', $inst->fresh()->tin_number);

        // 4. Editing a rejected vacancy automatically resubmits it as Pending
        Livewire::test(VacancyManager::class)
            ->call('edit', $rejectedVacancy->id)
            ->set('description', 'Updated job description including full daytime & evening shift rotations.')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame(JobApprovalStatus::Pending, $rejectedVacancy->fresh()->approval_status);
        $this->assertNull($rejectedVacancy->fresh()->rejection_reason);

        // 5. Employer ATS pipeline previews CV inline and shows full cover letter in review modal
        Livewire::test(ApplicationPipeline::class)
            ->call('previewCv', $application->id)
            ->assertSee('Private encrypted document preview')
            ->call('openStatusModal', $application->id)
            ->assertSee('ISO 15189 clinical microbiology experience');

        // 6. Employer TalentSearch filters by Laboratory Cadre
        Livewire::test(TalentSearch::class)
            ->set('cadre', LabCadre::Scientist->value)
            ->assertSee($proUser->name)
            ->set('cadre', LabCadre::Assistant->value)
            ->assertDontSee($proUser->name);
    }

    public function test_expired_licence_renewal_lifecycle_and_admin_submission_indicators(): void
    {
        Mail::fake();
        Notification::fake();
        Storage::fake('local');

        $admin = User::factory()->admin()->create(['status' => AccountStatus::Active]);
        $admin->assignRole('admin');

        $proUser = User::factory()->professional()->create([
            'email' => 'renew.specialist@gmail.com',
            'status' => AccountStatus::Active,
        ]);
        $proUser->assignRole('professional');
        $profile = ProfessionalProfile::create([
            'user_id' => $proUser->id,
            'slug' => 'renew-specialist',
            'is_public' => true,
            'is_verified' => true,
        ]);
        $oldLicense = ProfessionalLicense::create([
            'professional_profile_id' => $profile->id,
            'registration_number' => 'HLPC-OLD-2025',
            'issue_date' => now()->subYear(),
            'expiry_date' => now()->addMonths(2),
            'status' => LicenseStatus::Active,
        ]);

        // 1. Admin marks licence as expired -> specialist notified & emailed, admin sees "New Licence Not Submitted"
        $this->actingAs($admin);
        Livewire::test(LicenseVerification::class)
            ->call('markExpired', $oldLicense->id)
            ->assertSee('New Licence Not Submitted');

        Mail::assertSent(AccountVerificationDecisionMail::class, fn ($m) => $m->hasTo('renew.specialist@gmail.com') && ! $m->approved);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Renewal Not Submitted');

        // 2. Specialist sees Expired Licence banner on dashboard, blocked from profile, ALLOWED on /professional/licenses
        $this->actingAs($proUser->fresh());
        $this->get(route('professional.dashboard'))
            ->assertOk()
            ->assertSee('Your Practising Licence Has Expired')
            ->assertSee('Renew Practising Licence Now');

        $this->get(route('professional.profile'))->assertRedirect(route('professional.dashboard'));
        $this->get(route('professional.licenses'))
            ->assertOk()
            ->assertSee('Renew Practising Licence');

        // 3. Specialist uploads renewed licence -> dashboard shows "New Licence Submitted", Admin sees "New Licence Submitted"
        Livewire::test(CredentialsManager::class)
            ->set('registration_number', 'HLPC-NEW-2026')
            ->set('issue_date', now()->format('Y-m-d'))
            ->set('expiry_date', now()->addYear()->format('Y-m-d'))
            ->set('license_file', UploadedFile::fake()->create('renewed-2026.pdf', 120, 'application/pdf'))
            ->call('submitLicense')
            ->assertHasNoErrors();

        $this->get(route('professional.dashboard'))
            ->assertOk()
            ->assertSee('Renewed Licence Received')
            ->assertSee('HLPC-NEW-2026');

        $newLicense = ProfessionalLicense::where('registration_number', 'HLPC-NEW-2026')->firstOrFail();

        $this->actingAs($admin);
        Livewire::test(LicenseVerification::class)
            ->assertSee('New Licence Submitted');

        // 4. Admin approves renewed licence -> Specialist regains full access to ALL features!
        Livewire::test(LicenseVerification::class)->call('approveLicense', $newLicense->id);

        $this->actingAs($proUser->fresh());
        $this->get(route('professional.dashboard'))
            ->assertOk()
            ->assertSee('Browse Lab Jobs')
            ->assertDontSee('Your Practising Licence Has Expired');
        $this->get(route('professional.profile'))->assertOk();
    }
}
