<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\ApplicationStatus;
use App\Enums\DocumentType;
use App\Enums\EmploymentType;
use App\Enums\InstitutionType;
use App\Enums\JobApprovalStatus;
use App\Enums\JobStatus;
use App\Enums\LicenseStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Livewire\Admin\InstitutionVerification;
use App\Livewire\Admin\JobModeration;
use App\Livewire\Admin\LicenseVerification;
use App\Livewire\Auth\RegisterFlow;
use App\Livewire\Auth\SignInDrawer;
use App\Livewire\Employer\ApplicationPipeline;
use App\Livewire\Front\HomeVacancies;
use App\Livewire\Front\JobShow;
use App\Mail\PasswordResetCodeMail;
use App\Mail\VerificationCodeMail;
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
use Database\Seeders\LabTaxonomiesSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\TanzaniaLocationsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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
}
