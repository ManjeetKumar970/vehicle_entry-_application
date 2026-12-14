<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate via username or email, enforcing active status and rate limits.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $identifier = trim((string) $this->input('login'));
        $field = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $user = User::query()
            ->whereRaw("LOWER({$field}) = ?", [Str::lower($identifier)])
            ->first();

        if (! $user || ! Hash::check((string) $this->input('password'), $user->password)) {
            RateLimiter::hit($this->throttleKey());

            activity('auth')
                ->withProperties([
                    'login_attempt' => $identifier,
                    'ip' => $this->ip(),
                    'user_agent' => $this->userAgent(),
                ])
                ->event('failed_login')
                ->log("Failed login attempt for '{$identifier}'");

            throw ValidationException::withMessages([
                'login' => __('auth.failed'),
            ]);
        }

        if (! $user->is_active || ($user->company_id !== null && $user->company && ! $user->company->is_active)) {
            RateLimiter::hit($this->throttleKey());

            activity('auth')
                ->causedBy($user)
                ->performedOn($user)
                ->withProperties([
                    'ip' => $this->ip(),
                    'user_agent' => $this->userAgent(),
                ])
                ->event('blocked_login')
                ->log("Inactive user/company {$user->username} attempted login");

            throw ValidationException::withMessages([
                'login' => ! $user->is_active
                    ? __('auth.inactive')
                    : 'Your company account is currently deactivated. Contact Super Admin.',
            ]);
        }

        Auth::login($user, $this->boolean('remember'));

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $this->ip(),
        ])->saveQuietly();

        activity('auth')
            ->causedBy($user)
            ->performedOn($user)
            ->withProperties([
                'ip' => $this->ip(),
                'user_agent' => $this->userAgent(),
            ])
            ->event('login')
            ->log("User {$user->username} logged in");

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'login' => __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower((string) $this->input('login')).'|'.$this->ip());
    }
}
