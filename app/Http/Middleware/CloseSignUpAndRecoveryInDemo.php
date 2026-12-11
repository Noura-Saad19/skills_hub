<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * A demo installation is for looking around, not for opening an account.
 *
 * With DEMO_MODE on, sign-up and password recovery answer 404: the forms
 * Fortify serves at /register, /forgot-password and /reset-password, and the
 * API endpoint at /api/register. Recovery goes too because a demo sends no
 * mail: with MAIL_MAILER=log the link lands in the log, so the page would
 * promise a message nobody receives.
 *
 * Login is left alone, because a visitor needs it to reach the accounts the
 * seeder creates. With the flag off this does nothing.
 */
class CloseSignUpAndRecoveryInDemo
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if (! config('demo.enabled')) {
            return $next($request);
        }

        if ($request->is('register', 'api/register', 'forgot-password', 'reset-password', 'reset-password/*')) {
            abort(404);
        }

        return $next($request);
    }
}
