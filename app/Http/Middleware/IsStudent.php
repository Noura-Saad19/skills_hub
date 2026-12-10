<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class IsStudent
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->role?->name === 'student') {
            return $next($request);
        }

        // A signed-in user without the role gets the same 404 as a page that does not
        // exist, for a browser and for a JSON caller alike, so the student area cannot
        // be mapped by trying URLs.
        abort(404);
    }
}
