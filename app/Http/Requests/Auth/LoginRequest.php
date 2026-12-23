<?php

namespace App\Http\Requests\Auth;

use App\Services\LoginThrottleService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials with 5-attempt / 15-min rate limiting.
     *
     * @throws ValidationException
     */
    public function authenticate(LoginThrottleService $throttle): void
    {
        $email = (string) $this->input('email');
        $ip = (string) ($this->ip() ?? '127.0.0.1');

        if ($throttle->tooManyAttempts($email, $ip)) {
            $message = $throttle->recordBlockedAttempt($email, $this);

            throw ValidationException::withMessages(['email' => $message]);
        }

        if (! Auth::attempt(['email' => trim($email), 'password' => (string) $this->input('password')], $this->boolean('remember'))) {
            $result = $throttle->recordFailure($email, $this);

            throw ValidationException::withMessages(['email' => $result['message']]);
        }

        $throttle->clearOnSuccess($email, $this);
    }
}
