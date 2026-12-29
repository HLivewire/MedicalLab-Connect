<?php

namespace App\Services;

use App\Models\LoginAttempt;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginThrottleService
{
    public const MAX_ATTEMPTS = 5;

    public const DECAY_SECONDS = 900; // 15 minutes

    public function throttleKey(string $email, string $ip): string
    {
        return 'login:'.Str::transliterate(Str::lower(trim($email)).'|'.$ip);
    }

    public function tooManyAttempts(string $email, string $ip): bool
    {
        return RateLimiter::tooManyAttempts($this->throttleKey($email, $ip), self::MAX_ATTEMPTS);
    }

    public function availableIn(string $email, string $ip): int
    {
        return max(1, RateLimiter::availableIn($this->throttleKey($email, $ip)));
    }

    public function lockoutMessage(string $email, string $ip): string
    {
        $seconds = $this->availableIn($email, $ip);
        $minutes = intdiv($seconds, 60);
        $remSeconds = $seconds % 60;

        if ($minutes > 0 && $remSeconds > 0) {
            return "Too many failed login attempts. Please try again in {$minutes} minute(s) and {$remSeconds} second(s).";
        }

        if ($minutes > 0) {
            return "Too many failed login attempts. Please try again in {$minutes} minute(s).";
        }

        return "Too many failed login attempts. Please try again in {$remSeconds} second(s).";
    }

    public function recordBlockedAttempt(string $email, Request $request): string
    {
        $ip = (string) ($request->ip() ?? '127.0.0.1');
        $cleanEmail = Str::lower(trim($email));

        event(new Lockout($request));

        LoginAttempt::create([
            'email' => $cleanEmail,
            'ip_address' => $ip,
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            'successful' => false,
            'locked_out' => true,
            'attempted_at' => now(),
        ]);

        return $this->lockoutMessage($cleanEmail, $ip);
    }

    /**
     * @return array{locked: bool, remaining: int, message: string}
     */
    public function recordFailure(string $email, Request $request): array
    {
        $ip = (string) ($request->ip() ?? '127.0.0.1');
        $cleanEmail = Str::lower(trim($email));
        $key = $this->throttleKey($cleanEmail, $ip);

        RateLimiter::hit($key, self::DECAY_SECONDS);

        $locked = RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS);
        $remaining = RateLimiter::remaining($key, self::MAX_ATTEMPTS);

        LoginAttempt::create([
            'email' => $cleanEmail,
            'ip_address' => $ip,
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            'successful' => false,
            'locked_out' => $locked,
            'attempted_at' => now(),
        ]);

        if ($locked) {
            event(new Lockout($request));
            Cache::forget('admin_nav_badges');

            activity('security')
                ->withProperties([
                    'email' => $cleanEmail,
                    'ip' => $ip,
                    'lockout_minutes' => 15,
                ])
                ->log('Login temporarily blocked after 5 consecutive failed attempts');

            return [
                'locked' => true,
                'remaining' => 0,
                'message' => $this->lockoutMessage($cleanEmail, $ip),
            ];
        }

        $message = $remaining === 1
            ? 'Invalid email or password. 1 login attempt remaining before a 15-minute lockout.'
            : "Invalid email or password. {$remaining} login attempts remaining.";

        return [
            'locked' => false,
            'remaining' => $remaining,
            'message' => $message,
        ];
    }

    public function clearOnSuccess(string $email, Request $request): void
    {
        $ip = (string) ($request->ip() ?? '127.0.0.1');
        $cleanEmail = Str::lower(trim($email));

        RateLimiter::clear($this->throttleKey($cleanEmail, $ip));

        LoginAttempt::create([
            'email' => $cleanEmail,
            'ip_address' => $ip,
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            'successful' => true,
            'locked_out' => false,
            'attempted_at' => now(),
        ]);
    }
}
