<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * A limit on the sign-up and password-reset posts.
 *
 * The login post already had one. These did not: registering sent a
 * verification email to any address a script cared to name, as fast as it could
 * ask, and asking for a reset link was only slowed by the broker's own sixty
 * seconds per account. Neither is a login, so neither was covered.
 *
 * The limits are per address, because that is what the abuse costs: mail sent,
 * rows created. They are deliberately loose - thirty sign-ups an hour is far
 * past anything a class does and far below what a script wants - so a shared
 * connection does not lock a whole room out of registering.
 *
 * A blocked attempt answers like a rejected form, in the page's language, rather
 * than a bare 429 page: whoever hits it is a person on a form, not an API client.
 */
class ThrottleAuthentication
{
    /** path => [attempts, minutes] */
    private const LIMITS = [
        'register' => [30, 60],
        'forgot-password' => [5, 1],
        'reset-password' => [5, 1],
    ];

    public function handle(Request $request, Closure $next)
    {
        if (! $request->isMethod('POST')) {
            return $next($request);
        }

        $path = trim($request->path(), '/');

        if (! isset(self::LIMITS[$path])) {
            return $next($request);
        }

        [$attempts, $minutes] = self::LIMITS[$path];
        $key = 'auth-throttle|'.$path.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, $attempts)) {
            throw ValidationException::withMessages([
                'email' => __('auth.tooManyAttempts', [
                    'seconds' => RateLimiter::availableIn($key),
                ]),
            ]);
        }

        RateLimiter::hit($key, $minutes * 60);

        return $next($request);
    }
}
