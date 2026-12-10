<?php

namespace App\Http\Controllers\Api;

use App\Actions\Fortify\CreateNewUser;
use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;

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
}
