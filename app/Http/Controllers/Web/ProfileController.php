<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Support\PasswordRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function index(Request $request){
        return view('web.profile.index', [
            'tokenCount' => $request->user()->tokens()->count(),
        ]);
    }

    /**
     * A student changing their own password. The current password has to be
     * given and checked, so a borrowed browser cannot be turned into a changed
     * account, and the new one goes through the shared rule like every other
     * entry point in the app.
     */
    public function updatePassword(Request $request)
    {
        // the demo accounts are shared: a password change here would lock every
        // other visitor out until the next reset, so it is refused, not only
        // hidden from the page
        abort_if(config('demo.enabled'), 403, __('web.demoAccountLocked'));

        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => PasswordRules::rules(),
        ]);

        $request->user()->update([
            'password' => Hash::make($request->password),
        ]);

        return back()->with('success', __('web.passwordUpdated'));
    }
}
