<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * A demo installation is for looking around, not for signing up.
 *
 * With DEMO_MODE on, both sign-up endpoints answer 404: the form Fortify serves
 * at /register and the API endpoint at /api/register. Login is left alone,
 * because a visitor needs it to reach the demo student the seeder creates, and
 * nothing else about auth changes. With the flag off this does nothing.
 */
class CloseRegistrationInDemo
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
        if (config('demo.enabled') && $request->is('register', 'api/register')) {
            abort(404);
        }

        return $next($request);
    }
}
