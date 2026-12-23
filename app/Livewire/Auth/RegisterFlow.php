<?php

namespace App\Livewire\Auth;

use App\Enums\AccountStatus;
use App\Enums\AvailabilityStatus;
use App\Enums\DocumentType;
use App\Enums\InstitutionType;
use App\Enums\LicenseStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Mail\VerificationCodeMail;
use App\Models\EmailVerificationCode;
use App\Models\Institution;
use App\Models\InstitutionDocument;
use App\Models\ProfessionalDocument;
use App\Models\ProfessionalLicense;
use App\Models\ProfessionalProfile;
use App\Models\User;
use App\Services\LoginThrottleService;
use App\Services\PrivateStorageService;
use App\Support\CachedTaxonomy;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.auth-split')]
#[Title('Register')]
class RegisterFlow extends Component
{
    use WithFileUploads;

    /** 'register' | 'verify' | 'login' */
    public string $step = 'register';

    /** 'professional' | 'employer' */
    public string $role = 'professional';

    // Lab Specialist fields
    public string $first_name = '';

    public string $last_name = '';

    public string $gender = 'male';

    public string $education_level = 'Degree';

    public mixed $education_certificate = null;

    // Hospital / Private Lab fields
    public string $institution_name = '';

    public string $institution_type = 'private_laboratory';

    public string $tin_number = '';

    // Shared Registration fields
    public string $email = '';

    public string $phone = '';

    public ?int $region_id = null;

    public mixed $license_file = null;

    // Segmented Licence Start Date (DD / MM / YYYY)
    public string $start_dd = '';

    public string $start_mm = '';

    public string $start_yyyy = '';

    // Segmented Licence Expiry Date (DD / MM / YYYY)
    public string $exp_dd = '';

    public string $exp_mm = '';

    public string $exp_yyyy = '';

    public string $password = '';

    public string $password_confirmation = '';

    // OTP Verification State
    public ?int $pendingUserId = null;

    public string $otpCode = '';

    public ?string $otpError = null;

    public ?string $otpInfo = null;

    public int $resendAvailableAt = 0;

    public bool $editingEmail = false;

    public string $updatedEmail = '';

    // Inline Login State (Step 3)
    public string $loginEmail = '';

    public string $loginPassword = '';

    public bool $loginRemember = false;

    public ?string $loginError = null;

    public function mount(): void
    {
        if (request()->query('role') === 'employer') {
            $this->role = 'employer';
        }
    }

    public function switchRole(string $targetRole): void
    {
        if (in_array($targetRole, ['professional', 'employer'], true)) {
            $this->role = $targetRole;
            $this->resetValidation();
        }
    }

    private function parseSegmentedDate(string $dd, string $mm, string $yyyy, string $fieldKey, string $label): ?Carbon
    {
        if (! preg_match('/^\d{1,2}$/', $dd) || ! preg_match('/^\d{1,2}$/', $mm) || ! preg_match('/^\d{4}$/', $yyyy)) {
            $this->addError($fieldKey, "Please enter a valid {$label} (DD / MM / YYYY).");

            return null;
        }

        $d = (int) $dd;
        $m = (int) $mm;
        $y = (int) $yyyy;

        if (! checkdate($m, $d, $y) || $y < 1990 || $y > 2060) {
            $this->addError($fieldKey, "The {$label} is not a valid calendar date.");

            return null;
        }

        return Carbon::createFromDate($y, $m, $d)->startOfDay();
    }

    public function register(PrivateStorageService $storage): void
    {
        $this->resetErrorBag();

        $rules = [
            'role' => ['required', Rule::in(['professional', 'employer'])],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'regex:/^0[67]\d{8}$/'],
            'region_id' => ['required', 'exists:regions,id'],
            'license_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];

        $messages = [
            'phone.regex' => 'Phone number must be exactly 10 digits and start with 06 or 07 (e.g. 0712345678).',
        ];

        if ($this->role === 'professional') {
            $rules['first_name'] = ['required', 'string', 'max:120'];
            $rules['last_name'] = ['required', 'string', 'max:120'];
            $rules['gender'] = ['required', Rule::in(['male', 'female'])];
            $rules['education_level'] = ['required', Rule::in(['Diploma', 'Degree'])];
            $rules['education_certificate'] = ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'];
        } else {
            $rules['institution_name'] = ['required', 'string', 'max:255'];
            $rules['institution_type'] = ['required', Rule::in(array_column(InstitutionType::cases(), 'value'))];
            $rules['tin_number'] = ['required', 'string', 'min:6', 'max:60'];
        }

        $this->validate($rules, $messages);

        $startDate = $this->parseSegmentedDate($this->start_dd, $this->start_mm, $this->start_yyyy, 'license_start', 'licence start date');
        $expiryDate = $this->parseSegmentedDate($this->exp_dd, $this->exp_mm, $this->exp_yyyy, 'license_expiry', 'licence expiry date');

        if (! $startDate || ! $expiryDate) {
            return;
        }

        if ($expiryDate->lessThanOrEqualTo($startDate)) {
            $this->addError('license_expiry', 'Licence expiry date must be after the start date.');

            return;
        }

        $roleEnum = $this->role === 'employer' ? UserRole::Employer : UserRole::Professional;
        $fullName = $roleEnum === UserRole::Professional
            ? trim($this->first_name.' '.$this->last_name)
            : trim($this->institution_name);

        $user = DB::transaction(function () use ($roleEnum, $fullName, $startDate, $expiryDate, $storage): User {
            $user = User::create([
                'name' => $fullName,
                'email' => strtolower(trim($this->email)),
                'phone' => trim($this->phone),
                'password' => Hash::make($this->password),
                'role' => $roleEnum,
                'status' => AccountStatus::Pending,
                'email_verified_at' => null,
            ]);

            $user->assignRole($roleEnum->value);

            if ($roleEnum === UserRole::Professional) {
                $profile = ProfessionalProfile::create([
                    'user_id' => $user->id,
                    'slug' => Str::slug($fullName).'-'.Str::lower(Str::random(5)),
                    'gender' => $this->gender,
                    'highest_qualification' => $this->education_level.' in Medical Laboratory Sciences',
                    'region_id' => $this->region_id,
                    'availability_status' => AvailabilityStatus::Available,
                    'is_public' => true,
                    'is_verified' => false,
                ]);

                $storedLicense = $storage->store($this->license_file, 'private/licenses/'.$profile->id);
                ProfessionalLicense::create([
                    'professional_profile_id' => $profile->id,
                    'regulatory_body' => 'Health Laboratory Practitioners Council (HLPC)',
                    'registration_number' => 'PENDING-'.strtoupper(Str::random(8)),
                    'issue_date' => $startDate,
                    'expiry_date' => $expiryDate,
                    'status' => LicenseStatus::PendingVerification,
                    'document_path' => $storedLicense['path'],
                ]);

                $storedCert = $storage->store($this->education_certificate, 'private/professional-docs/'.$profile->id);
                ProfessionalDocument::create([
                    'professional_profile_id' => $profile->id,
                    'type' => DocumentType::AcademicCertificate,
                    'title' => $this->education_level.' Academic Certificate',
                    'original_name' => $storedCert['original_name'],
                    'disk' => $storedCert['disk'],
                    'file_path' => $storedCert['path'],
                    'mime_type' => $storedCert['mime_type'],
                    'file_size' => $storedCert['size'],
                    'verification_status' => VerificationStatus::Pending,
                ]);
            } else {
                $institution = Institution::create([
                    'user_id' => $user->id,
                    'name' => trim($this->institution_name),
                    'slug' => Str::slug($this->institution_name).'-'.Str::lower(Str::random(5)),
                    'institution_type' => $this->institution_type,
                    'tin_number' => trim($this->tin_number),
                    'license_start_date' => $startDate,
                    'license_expiry_date' => $expiryDate,
                    'region_id' => $this->region_id,
                    'contact_email' => $user->email,
                    'contact_phone' => $user->phone,
                    'verification_status' => VerificationStatus::Pending,
                ]);

                $storedInstLicense = $storage->store($this->license_file, 'private/institution-docs/'.$institution->id);
                InstitutionDocument::create([
                    'institution_id' => $institution->id,
                    'document_type' => 'Operating Licence',
                    'title' => 'Hospital / Laboratory Operating Licence',
                    'original_name' => $storedInstLicense['original_name'],
                    'disk' => $storedInstLicense['disk'],
                    'file_path' => $storedInstLicense['path'],
                    'mime_type' => $storedInstLicense['mime_type'],
                    'file_size' => $storedInstLicense['size'],
                    'verification_status' => VerificationStatus::Pending,
                ]);
            }

            return $user;
        });

        $this->pendingUserId = $user->id;
        $this->issueVerificationCode($user);

        activity()->causedBy($user)->log('Registered new '.$roleEnum->label().' account (awaiting email OTP)');

        $this->reset(['password', 'password_confirmation', 'license_file', 'education_certificate']);
        $this->step = 'verify';
    }

    private function issueVerificationCode(User $user): void
    {
        // Cryptographically secure 6-digit OTP
        $plainCode = (string) random_int(100000, 999999);

        EmailVerificationCode::where('user_id', $user->id)
            ->where('purpose', EmailVerificationCode::PURPOSE_EMAIL_VERIFY)
            ->whereNull('verified_at')
            ->delete();

        EmailVerificationCode::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'purpose' => EmailVerificationCode::PURPOSE_EMAIL_VERIFY,
            'code_hash' => Hash::make($plainCode),
            'attempts' => 0,
            'max_attempts' => 5,
            'expires_at' => now()->addMinutes(10),
            'last_sent_at' => now(),
        ]);

        Mail::to($user->email)->send(new VerificationCodeMail($user->name, $plainCode, 10));

        $this->resendAvailableAt = now()->addSeconds(60)->timestamp;
        $this->otpError = null;
        $this->otpInfo = 'We sent a 6-digit verification code to '.$user->email.'.';
    }

    public function openChangeEmail(): void
    {
        $this->otpError = null;
        $this->resetValidation();
        $this->updatedEmail = $this->email;
        $this->editingEmail = true;
    }

    public function cancelChangeEmail(): void
    {
        $this->resetValidation();
        $this->editingEmail = false;
    }

    public function updatePendingEmail(): void
    {
        $this->otpError = null;

        if (! $this->pendingUserId) {
            return;
        }

        $this->validate([
            'updatedEmail' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->pendingUserId)],
        ], [
            'updatedEmail.required' => 'Please enter your email address.',
            'updatedEmail.email' => 'Please enter a valid email address.',
            'updatedEmail.unique' => 'That email address is already registered.',
        ]);

        $user = User::findOrFail($this->pendingUserId);
        $cleanEmail = strtolower(trim($this->updatedEmail));
        $user->forceFill(['email' => $cleanEmail])->save();

        $this->email = $cleanEmail;
        $this->editingEmail = false;
        $this->otpCode = '';

        $this->issueVerificationCode($user);
        $this->dispatch('register-otp-cleared', until: $this->resendAvailableAt);
    }

    public function resendCode(): void
    {
        $this->otpError = null;

        if (! $this->pendingUserId) {
            return;
        }

        $latest = EmailVerificationCode::where('user_id', $this->pendingUserId)
            ->where('purpose', EmailVerificationCode::PURPOSE_EMAIL_VERIFY)
            ->latest()
            ->first();
        if ($latest && $latest->last_sent_at && $latest->last_sent_at->diffInSeconds(now()) < 60) {
            $wait = 60 - (int) $latest->last_sent_at->diffInSeconds(now());
            $this->otpError = "Please wait {$wait} second(s) before requesting a new code.";

            return;
        }

        $user = User::findOrFail($this->pendingUserId);
        $this->issueVerificationCode($user);
        $this->otpCode = '';
        $this->otpInfo = 'We sent a fresh 6-digit verification code to '.$user->email.'.';
        $this->dispatch('register-otp-cleared', until: $this->resendAvailableAt);
    }

    public function verifyOtp(): void
    {
        $this->otpError = null;
        $this->otpInfo = null;

        $cleaned = preg_replace('/\D/', '', $this->otpCode) ?? '';
        if (strlen($cleaned) !== 6) {
            $this->otpError = 'Please enter the 6-digit verification code.';

            return;
        }

        $record = EmailVerificationCode::query()
            ->where('user_id', $this->pendingUserId)
            ->where('purpose', EmailVerificationCode::PURPOSE_EMAIL_VERIFY)
            ->whereNull('verified_at')
            ->latest()
            ->first();

        if (! $record) {
            $this->otpError = 'No active verification code found. Please click Resend code.';

            return;
        }

        if ($record->isExpired()) {
            $this->otpError = 'This verification code has expired. Please request a new code.';

            return;
        }

        if ($record->isLocked()) {
            $this->otpError = 'Too many incorrect attempts. This code is locked — please request a new code.';

            return;
        }

        if (! Hash::check($cleaned, $record->code_hash)) {
            $record->increment('attempts');
            $remaining = max(0, $record->max_attempts - $record->attempts);
            $this->otpError = $remaining > 0
                ? "Invalid code. {$remaining} attempt(s) remaining."
                : 'Too many wrong guesses. Code invalidated — please click Resend code.';

            return;
        }

        $record->update(['verified_at' => now()]);

        $user = $record->user;
        $user->forceFill([
            'email_verified_at' => now(),
        ])->save();

        activity()->causedBy($user)->log('Verified email address via 6-digit OTP');

        $this->loginEmail = $user->email;
        $this->loginPassword = '';
        $this->step = 'login';
    }

    public function signIn(LoginThrottleService $throttle): mixed
    {
        $this->loginError = null;

        $this->validate([
            'loginEmail' => ['required', 'email'],
            'loginPassword' => ['required', 'string'],
        ]);

        $request = request();
        $cleanEmail = trim($this->loginEmail);
        $ip = (string) ($request->ip() ?? '127.0.0.1');

        if ($throttle->tooManyAttempts($cleanEmail, $ip)) {
            $this->loginError = $throttle->recordBlockedAttempt($cleanEmail, $request);

            return null;
        }

        if (! Auth::attempt(['email' => $cleanEmail, 'password' => $this->loginPassword], $this->loginRemember)) {
            $result = $throttle->recordFailure($cleanEmail, $request);
            $this->loginError = $result['message'];

            return null;
        }

        $throttle->clearOnSuccess($cleanEmail, $request);

        /** @var User $user */
        $user = Auth::user();
        if ($user->status === AccountStatus::Suspended) {
            Auth::logout();
            $this->loginError = 'Your account has been suspended. Please contact support.';

            return null;
        }

        if ($request->hasSession()) {
            $request->session()->regenerate();
            $request->session()->put([
                'last_activity_at' => now()->timestamp,
                'logged_in_at' => now()->toIso8601String(),
                'login_ip' => $ip,
                'user_role' => $user->role->value,
            ]);
        }
        $user->forceFill(['last_login_at' => now()])->save();

        activity()->causedBy($user)->log('Signed in after OTP verification');

        return $this->redirectRoute($user->role->dashboardRoute());
    }

    public function render(): View
    {
        $regions = CachedTaxonomy::regions();

        return view('livewire.auth.register-flow', compact('regions'));
    }
}
