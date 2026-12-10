<?php

namespace App\Http\Controllers\Api;

use App\Actions\Fortify\CreateNewUser;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request, CreateNewUser $creator)
    {
        $student = $creator->create($request->only(['name', 'email', 'password', 'password_confirmation']));
        event(new Registered($student));

        // Laravel's verified middleware gates all attempt routes. The token is
        // usable there only after verification through the web flow.
        return response()->json(['token' => $student->createToken('exam-api')->plainTextToken], 201);
    }

    /**
     * A new token for an existing account.
     *
     * Tokens expire after thirty days, so there has to be a way to get another
     * one without registering again. This is that way: the same email and
     * password as the web login, answered with a token.
     *
     * A wrong password and an address with no account get the same answer, so the
     * endpoint cannot be used to find out who has an account here. A hash is
     * checked in both cases too, so neither answers faster than the other.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|string|email|max:255',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $credentials['email'])->first();

        $hash = $user ? $user->password : '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

        if (! Hash::check($credentials['password'], $hash) || $user === null) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        return response()->json(['token' => $user->createToken('exam-api')->plainTextToken]);
    }
}
