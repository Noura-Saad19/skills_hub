<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Support\PasswordRules;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateLocalAdmin extends Command
{
    protected $signature = 'skills-hub:local-admin';

    protected $description = 'Create a local admin or super admin for this installation only';

    public function handle(): int
    {
        if (! app()->environment('local')) {
            $this->error('This command runs only in the local environment.');
            return 1;
        }

        if (! $this->input->isInteractive()) {
            $this->error('Run this command interactively.');
            return 1;
        }

        $roleName = $this->choice('Which role should this account have?', ['admin', 'superadmin'], 'admin');

        $role = Role::where('name', $roleName)->first();
        if ($role === null) {
            $this->error('Run the local demo seeder first.');
            return 1;
        }

        $fields = [
            'name' => $this->ask('Name'),
            'email' => $this->ask('Email address (use a local test address)'),
            'password' => $this->secret(sprintf('Choose a local password (at least %d characters)', PasswordRules::MIN), false),
        ];
        $fields['password_confirmation'] = $this->secret('Confirm your local password', false);

        $validator = Validator::make($fields, [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => PasswordRules::rules(),
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            return 1;
        }

        User::forceCreate([
            'name' => $fields['name'],
            'email' => $fields['email'],
            'password' => Hash::make($fields['password']),
            'role_id' => $role->id,
            'email_verified_at' => now(),
        ]);

        $this->info(sprintf(
            'Local %s created. No email was sent.',
            $roleName === 'superadmin' ? 'super admin' : 'admin'
        ));
        return 0;
    }
}
