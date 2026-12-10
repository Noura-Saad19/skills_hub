<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Three headers the app never sent.
 *
 * X-Frame-Options stops another site from loading a page here inside a frame,
 * which matters most for the dashboard: a signed-in admin could otherwise be
 * walked into clicking a button they cannot see. X-Content-Type-Options stops a
 * browser from guessing that a file is a type the server did not send, which is
 * how an uploaded file gets treated as a page. Referrer-Policy keeps the address
 * of a private page out of the referer sent to wherever a link leads.
 *
 * No Content-Security-Policy here on purpose: this app carries inline scripts
 * and inline styles, and a policy written around them would either be useless
 * or break the pages. That needs its own pass, not a header added in passing.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (! method_exists($response, 'header')) {
            return $response;
        }

        return $response
            ->header('X-Frame-Options', 'SAMEORIGIN')
            ->header('X-Content-Type-Options', 'nosniff')
            ->header('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->header('X-Permitted-Cross-Domain-Policies', 'none');
    }
}
