<?php

namespace App\Http\Middleware;

use App\Models\Role;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CanEnterDashboard
{
    /**
     * Handle an incoming request.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {

        $roleName = Auth::user()?->role?->name;
        if ($roleName == 'superadmin' or $roleName == 'admin') {
            return $next($request);

        }

        // A signed-in user without the role gets the same 404 as a page that does
        // not exist, so the dashboard cannot be mapped by trying URLs.
        abort(404);
    }
}
