<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * One-click sign-in for the demo accounts.
 *
 * A visitor from a CV should see the site, not type a password. The demo login
 * page offers a button per role and this controller signs that role in, using
 * the accounts config/demo.php already describes for the seeder and the banner.
 *
 * Two things keep this a demo and not a hole. The route answers 404 unless
 * DEMO_MODE is on, so a normal installation has no such door. And the only
 * accounts it can ever sign in are the ones written in config/demo.php: the
 * role comes from the route, the account comes from the config, and no request
 * input picks an email. An address that is not one of those demo accounts is
 * simply not found.
 */
class DemoLoginController extends Controller
{
    /**
     * Sign in as the demo account for one role.
     *
     * @param  string  $role
     * @return \Illuminate\Http\RedirectResponse
     */
    public function login(Request $request, $role)
    {
        abort_unless(config('demo.enabled'), 404);

        $account = config('demo.accounts.'.$role);

        abort_unless(is_array($account) && isset($account['email']), 404);

        $user = User::where('email', $account['email'])->first();

        abort_if($user === null, 404);

        Auth::login($user);

        $request->session()->regenerate();

        // An admin lands on the dashboard, a student on the public site. The
        // role in the config decides, not the request, and a missing relation
        // simply means the public site.
        $isAdmin = $user->role && $user->role->name === $account['role'] && $account['role'] === 'admin';

        return redirect()->intended($isAdmin ? url('dashboard') : url('/'));
    }
}
