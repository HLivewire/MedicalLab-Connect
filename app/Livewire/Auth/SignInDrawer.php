<?php

namespace App\Livewire\Auth;

use App\Enums\AccountStatus;
use App\Mail\PasswordResetCodeMail;
use App\Models\EmailVerificationCode;
use App\Models\User;
use App\Services\LoginThrottleService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Component;
use Throwable;

class SignInDrawer extends Component
{
    /**
     * Drawer stage: 'login' | 'forgot_email' | 'forgot_otp' | 'forgot_reset'
     */
    public string $step = 'login';

    // Stage 1: Sign In
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public ?string $loginError = null;

    public ?string $loginSuccess = null;

    // Stage 2-4: Forgot Password with 6-digit Gmail OTP
    public string $resetEmail = '';

    public ?int $resetUserId = null;

    public string $resetOtpCode = '';

    public ?string $resetError = null;

    public ?string $resetInfo = null;

    public int $resendAvailableAt = 0;

    public bool $otpVerified = false;

    public string $newPassword = '';

    public string $newPasswordConfirmation = '';

    public function mount(): void
    {
        $oldEmail = old('email');
        if (is_string($oldEmail) && $oldEmail !== '') {
            $this->email = $oldEmail;
        }
    }

    public function goToForgot(): void
    {
        $this->resetValidation();
        $this->loginError = null;
        $this->loginSuccess = null;
        $this->resetError = null;
        $this->resetInfo = null;
        $this->otpVerified = false;
        $this->resetOtpCode = '';
        $this->newPassword = '';
        $this->newPasswordConfirmation = '';

        if ($this->email !== '' && $this->resetEmail === '') {
            $this->resetEmail = $this->email;
        }

        $this->step = 'forgot_email';
        $this->dispatch('drawer-step-changed', step: 'forgot_email');
    }

    public function backToLogin(bool $preserveNotice = false): void
    {
        $this->resetValidation();
        $this->resetError = null;
        $this->resetInfo = null;
        $this->loginError = null;
        if (! $preserveNotice) {
            $this->loginSuccess = null;
        }
        $this->step = 'login';
        $this->dispatch('drawer-step-changed', step: 'login');
    }

    public function signIn(LoginThrottleService $throttle): mixed
    {
        $this->loginError = null;
        $this->loginSuccess = null;

        $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $request = request();
        $cleanEmail = trim($this->email);
        $ip = (string) ($request->ip() ?? '127.0.0.1');

        if ($throttle->tooManyAttempts($cleanEmail, $ip)) {
            $this->loginError = $throttle->recordBlockedAttempt($cleanEmail, $request);

            return null;
        }

        if (! Auth::attempt(['email' => $cleanEmail, 'password' => $this->password], $this->remember)) {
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
        activity()->causedBy($user)->log('Signed in via drawer');

        return $this->redirectRoute($user->role->dashboardRoute());
    }

    public function sendResetCode(): void
    {
        $this->resetError = null;
        $this->resetInfo = null;

        $this->validate([
            'resetEmail' => ['required', 'email', 'max:255'],
        ], [
            'resetEmail.required' => 'Please enter your registered email address.',
            'resetEmail.email' => 'Please enter a valid email address.',
        ]);

        $email = strtolower(trim($this->resetEmail));
        $user = User::where('email', $email)->first();

        if (! $user) {
            $this->resetError = 'We could not find an account registered with that email address.';

            return;
        }

        $latest = EmailVerificationCode::where('user_id', $user->id)
            ->where('purpose', EmailVerificationCode::PURPOSE_PASSWORD_RESET)
            ->latest()
            ->first();

        if ($latest && $latest->last_sent_at && $latest->last_sent_at->diffInSeconds(now()) < 60) {
            $wait = 60 - (int) $latest->last_sent_at->diffInSeconds(now());
            $this->resetError = "Please wait {$wait} second(s) before requesting another code.";

            return;
        }

        if (! $this->issueResetCode($user)) {
            return;
        }

        $this->resetUserId = $user->id;
        $this->resetEmail = $user->email;
        $this->resetOtpCode = '';
        $this->otpVerified = false;
        $this->step = 'forgot_otp';
        $this->dispatch('drawer-step-changed', step: 'forgot_otp');
    }

    public function resendResetCode(): void
    {
        $this->resetError = null;

        if (! $this->resetUserId) {
            $this->step = 'forgot_email';

            return;
        }

        $latest = EmailVerificationCode::where('user_id', $this->resetUserId)
            ->where('purpose', EmailVerificationCode::PURPOSE_PASSWORD_RESET)
            ->latest()
            ->first();

        if ($latest && $latest->last_sent_at && $latest->last_sent_at->diffInSeconds(now()) < 60) {
            $wait = 60 - (int) $latest->last_sent_at->diffInSeconds(now());
            $this->resetError = "Please wait {$wait} second(s) before resending the code.";

            return;
        }

        $user = User::find($this->resetUserId);
        if (! $user) {
            $this->step = 'forgot_email';

            return;
        }

        if ($this->issueResetCode($user)) {
            $this->resetOtpCode = '';
            $this->resetInfo = 'We sent a fresh 6-digit verification code to '.$user->email.'.';
            $this->dispatch('drawer-otp-cleared');
        }
    }

    public function verifyResetCode(): void
    {
        $this->resetError = null;
        $this->resetInfo = null;

        $cleaned = preg_replace('/\D/', '', $this->resetOtpCode) ?? '';
        if (strlen($cleaned) !== 6) {
            $this->resetError = 'Please enter the 6-digit verification code sent to your email.';

            return;
        }

        $record = EmailVerificationCode::query()
            ->where('user_id', $this->resetUserId)
            ->where('purpose', EmailVerificationCode::PURPOSE_PASSWORD_RESET)
            ->whereNull('verified_at')
            ->latest()
            ->first();

        if (! $record) {
            $this->resetError = 'No active reset code found. Please click Resend code.';

            return;
        }

        if ($record->isExpired()) {
            $this->resetError = 'This reset code has expired. Please request a new code.';

            return;
        }

        if ($record->isLocked()) {
            $this->resetError = 'Too many incorrect attempts. This code is locked — please request a new code.';

            return;
        }

        if (! Hash::check($cleaned, $record->code_hash)) {
            $record->increment('attempts');
            $remaining = max(0, $record->max_attempts - $record->attempts);

            $this->resetError = $remaining > 0
                ? "Incorrect code. You have {$remaining} attempt(s) remaining."
                : 'Too many incorrect attempts. Please request a new code.';

            return;
        }

        $record->forceFill(['verified_at' => now()])->save();

        $this->otpVerified = true;
        $this->newPassword = '';
        $this->newPasswordConfirmation = '';
        $this->step = 'forgot_reset';
        $this->dispatch('drawer-step-changed', step: 'forgot_reset');
    }

    public function resetPassword(): void
    {
        $this->resetError = null;

        if (! $this->otpVerified || ! $this->resetUserId) {
            $this->resetError = 'Please verify your 6-digit reset code first.';
            $this->step = 'forgot_email';

            return;
        }

        $this->validate([
            'newPassword' => ['required', 'string', 'min:8', 'same:newPasswordConfirmation'],
            'newPasswordConfirmation' => ['required', 'string', 'min:8'],
        ], [
            'newPassword.required' => 'Please enter a new password.',
            'newPassword.min' => 'Password must be at least 8 characters.',
            'newPassword.same' => 'The new password and confirmation password do not match.',
            'newPasswordConfirmation.required' => 'Please retype your new password.',
        ]);

        $user = User::findOrFail($this->resetUserId);
        $user->forceFill([
            'password' => Hash::make($this->newPassword),
            'remember_token' => Str::random(60),
        ])->save();

        EmailVerificationCode::where('user_id', $user->id)
            ->where('purpose', EmailVerificationCode::PURPOSE_PASSWORD_RESET)
            ->delete();

        activity()->causedBy($user)->log('Reset password via email OTP');

        // Auto-fill email in Sign In form and clear sensitive reset fields
        $this->email = $user->email;
        $this->password = '';
        $this->newPassword = '';
        $this->newPasswordConfirmation = '';
        $this->resetOtpCode = '';
        $this->otpVerified = false;
        $this->resetUserId = null;
        $this->loginSuccess = 'Password reset successfully! Enter your new password to sign in.';
        $this->step = 'login';
        $this->dispatch('drawer-step-changed', step: 'login-after-reset');
    }

    private function issueResetCode(User $user): bool
    {
        $plainCode = (string) random_int(100000, 999999);

        EmailVerificationCode::where('user_id', $user->id)
            ->where('purpose', EmailVerificationCode::PURPOSE_PASSWORD_RESET)
            ->whereNull('verified_at')
            ->delete();

        $record = EmailVerificationCode::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'purpose' => EmailVerificationCode::PURPOSE_PASSWORD_RESET,
            'code_hash' => Hash::make($plainCode),
            'attempts' => 0,
            'max_attempts' => 5,
            'expires_at' => now()->addMinutes(10),
            'last_sent_at' => now(),
        ]);

        try {
            Mail::to($user->email)->send(new PasswordResetCodeMail($user->name, $plainCode, 10));
        } catch (Throwable $e) {
            $record->delete();
            report($e);
            $this->resetError = 'Could not send email right now. Please check your internet connection and try again.';

            return false;
        }

        $this->resendAvailableAt = now()->addSeconds(60)->timestamp;
        $this->resetInfo = 'We sent a 6-digit verification code to '.$user->email.'.';

        return true;
    }

    public function render(): View
    {
        return view('livewire.auth.sign-in-drawer');
    }
}
