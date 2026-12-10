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

        return $request->expectsJson() ? response()->json(['message' => 'Forbidden.'], 403) : redirect(url('/'));
    }
}
