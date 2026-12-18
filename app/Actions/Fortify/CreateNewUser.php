<?php

namespace App\Actions\Fortify;

use App\Models\Role;
use App\Models\User;
use App\Rules\NotABreachedPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use App\Notifications\StudentRegistered;
use App\Support\NotificationAudience;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param array $input
     * @return \App\Models\User
     */
    public function create(array $input)
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            // bail first: the breach check is the only rule here that leaves
            // the server, so a password the local rules already refuse must not
            // cost a request to the breach service.
            'password' => array_merge(
                ['bail'],
                $this->passwordRules(),
                [new NotABreachedPassword()]
            ),
        ])->validate();

        // an install that has run the migrations but not the seeder used to fail
        // here with "Attempt to read property "id" on null" and a bare 500
        $studentRole = Role::firstOrCreate(['name' => 'student']);

        // the role is attached, not mass assigned: role_id is not fillable, and a
        // role coming from request input is exactly the hole this closes
        $student = new User([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
        ]);
        $student->role()->associate($studentRole);
        $student->save();

        // the bell: the people who run the site are told an account was created
        NotificationAudience::send(NotificationAudience::admins(), new StudentRegistered($student));

        return $student;
    }
}
