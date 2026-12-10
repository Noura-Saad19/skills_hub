<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\PasswordRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AdminProfileController extends Controller
{
    public function index()
    {
        $admin = Auth::user();
        $roleName = optional($admin->role)->name;

        $data['admin'] = $admin;
        $data['roleLabel'] = trans()->has('admin.roles.' . $roleName)
            ? __('admin.roles.' . $roleName)
            : $roleName;
        $data['needsCurrentPassword'] = $this->needsCurrentPassword();
        $data['tokenCount'] = $admin->tokens()->count();

        return view('admin.profile.index')->with($data);
    }

    public function updateInfo(Request $request)
    {
        $admin = Auth::user();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $admin->id,
        ]);

        $admin->update([
            'name' => $request->name,
            'email' => $request->email,
        ]);

        $request->session()->flash('msg', __('admin.profileUpdated'));
        return back();
    }

    public function updatePassword(Request $request)
    {
        $rules = [
            'password' => PasswordRules::rules(),
        ];

        if ($this->needsCurrentPassword()) {
            $rules['current_password'] = 'required|current_password';
        }

        $request->validate($rules);

        Auth::user()->update([
            'password' => Hash::make($request->password),
        ]);

        // Laravel's own password confirmation stamp, the same thing Fortify writes
        // after a successful password change: the session is confirmed again now.
        session(['auth.password_confirmed_at' => time()]);

        $request->session()->flash('msg', __('admin.passwordChanged'));
        return back();
    }

    /**
     * Same rule Laravel's RequirePassword middleware uses: the session counts as
     * password-confirmed until config('auth.password_timeout') seconds have passed
     * since auth.password_confirmed_at. No timestamp means never confirmed, so the
     * current password field is shown.
     */
    private function needsCurrentPassword()
    {
        $confirmedAt = time() - (int) session('auth.password_confirmed_at', 0);

        return $confirmedAt > (int) config('auth.password_timeout', 10800);
    }
}
