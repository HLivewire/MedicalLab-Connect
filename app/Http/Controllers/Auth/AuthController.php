<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AccountStatus;
use App\Enums\AvailabilityStatus;
use App\Enums\InstitutionType;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Institution;
use App\Models\ProfessionalProfile;
use App\Models\Region;
use App\Models\User;
use App\Services\LoginThrottleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): RedirectResponse
    {
        return redirect()->route('home')->with('open_signin_drawer', true);
    }

    public function login(LoginRequest $request, LoginThrottleService $throttle): RedirectResponse
    {
        try {
            $request->authenticate($throttle);
        } catch (ValidationException $e) {
            return back()
                ->withErrors($e->errors())
                ->with('open_signin_drawer', true)
                ->onlyInput('email');
        }

        /** @var User $user */
        $user = Auth::user();

        if ($user->status === AccountStatus::Suspended) {
            Auth::logout();

            return back()
                ->withErrors(['email' => 'Your account has been suspended. Please contact support.'])
                ->with('open_signin_drawer', true)
                ->onlyInput('email');
        }

        $request->session()->regenerate();
        $request->session()->put([
            'last_activity_at' => now()->timestamp,
            'logged_in_at' => now()->toIso8601String(),
            'login_ip' => $request->ip(),
            'user_role' => $user->role->value,
        ]);

        $user->forceFill(['last_login_at' => now()])->save();

        activity()->causedBy($user)->log('Signed in to Clinical Lab Connect');

        return redirect()->intended(route($user->role->dashboardRoute()));
    }

    public function showRegister(Request $request): View
    {
        $defaultRole = $request->query('role') === 'employer' ? 'employer' : 'professional';
        $regions = Region::query()->orderBy('name')->get();

        return view('auth.register', compact('defaultRole', 'regions'));
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', Rule::in([UserRole::Professional->value, UserRole::Employer->value])],
            'gender' => ['nullable', Rule::in(['male', 'female'])],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'region_id' => ['nullable', 'exists:regions,id'],
            'institution_name' => ['required_if:role,employer', 'nullable', 'string', 'max:255'],
            'institution_type' => ['nullable', Rule::in(array_column(InstitutionType::cases(), 'value'))],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $role = UserRole::from($validated['role']);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'role' => $role,
            'status' => AccountStatus::Pending,
            'email_verified_at' => now(),
            'last_login_at' => now(),
        ]);

        $user->assignRole($role->value);

        if ($role === UserRole::Professional) {
            ProfessionalProfile::create([
                'user_id' => $user->id,
                'slug' => Str::slug($user->name).'-'.Str::lower(Str::random(5)),
                'gender' => $validated['gender'] ?? 'male',
                'region_id' => $validated['region_id'] ?? null,
                'availability_status' => AvailabilityStatus::Available,
                'is_public' => true,
                'is_verified' => false,
            ]);
        } else {
            $instName = $validated['institution_name'] ?: $user->name.' Laboratory';
            Institution::create([
                'user_id' => $user->id,
                'name' => $instName,
                'slug' => Str::slug($instName).'-'.Str::lower(Str::random(5)),
                'institution_type' => $validated['institution_type'] ?? InstitutionType::PrivateLaboratory->value,
                'region_id' => $validated['region_id'] ?? null,
                'contact_email' => $user->email,
                'contact_phone' => $user->phone,
                'verification_status' => VerificationStatus::Pending,
            ]);
        }

        activity()->causedBy($user)->log('Registered new '.$role->label().' account');

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route($role->dashboardRoute())
            ->with('success', 'Welcome to Clinical Lab Connect! Complete your profile and upload verification documents to get started.');
    }

    public function logout(Request $request): RedirectResponse
    {
        if ($user = $request->user()) {
            activity()->causedBy($user)->log('Signed out of Clinical Lab Connect');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
