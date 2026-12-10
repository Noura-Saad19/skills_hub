<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateLocalAdmin extends Command
{
    protected $signature = 'skills-hub:local-admin';

    protected $description = 'Create an admin for this local installation only';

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

        $role = Role::where('name', 'admin')->first();
        if ($role === null) {
            $this->error('Run the local demo seeder first.');
            return 1;
        }

        $fields = [
            'name' => $this->ask('Name'),
            'email' => $this->ask('Email address (use a local test address)'),
            'password' => $this->secret('Choose a local password (at least 12 characters)', false),
        ];
        $fields['password_confirmation'] = $this->secret('Confirm your local password', false);

        $validator = Validator::make($fields, [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:12|max:72|confirmed',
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

        $this->info('Local admin created. No email was sent.');
        return 0;
    }
}
