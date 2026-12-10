<?php

namespace App\Http\Middleware;

use App\Models\Role;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class  IsSuperAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
//        $superAdminRole = Role::where('name','superadmin')->first();
        if (Auth::user()?->role?->name == 'superadmin'){
            return $next($request);

        }

        // Same 404 as a page that does not exist: the super-admin area must not be
        // distinguishable from a wrong URL.
        abort(404);

    }
}
