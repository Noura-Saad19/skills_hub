<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * Cutting off every API token an account has handed out.
 *
 * A token is a password that never changes, so it needs a way out that does not
 * depend on the device that holds it: the phone is lost, the laptop is sold, a
 * token shows up somewhere it should not. One button here revokes all of them
 * for the signed-in account, from either profile page.
 *
 * What it does not do: end the browser session making the request, and end the
 * sessions on other devices. Sessions are files on this install, not rows in a
 * table, so there is nothing to delete for them; the README says so plainly
 * rather than letting the button promise more than it does.
 */
class ApiTokenController extends Controller
{
    public function destroy(Request $request)
    {
        abort_if(config('demo.enabled'), 403, __('web.demoAccountLocked'));

        $user = $request->user();
        $revoked = $user->tokens()->count();

        $user->tokens()->delete();

        $message = $revoked === 0
            ? __('web.apiTokensNoneToRevoke')
            : trans_choice('web.apiTokensRevoked', $revoked, ['count' => $revoked]);

        // the dashboard shows session('msg'), the public site shows session('success')
        $request->session()->flash('success', $message);
        $request->session()->flash('msg', $message);

        return back();
    }
}
