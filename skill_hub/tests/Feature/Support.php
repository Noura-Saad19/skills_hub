<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;

/**
 * Synthetic fixtures only. Nothing here is read from the real database or the
 * old SQL dump, and the password is a throwaway string used inside the test run.
 */
trait Support
{
    protected function makeUser(string $role, bool $verified = true): User
    {
        $roleRow = Role::firstOrCreate(['name' => $role]);

        return User::forceCreate([
            'name' => 'Test ' . $role,
            'email' => $role . '-' . uniqid() . '@example.test',
            'password' => bcrypt('test-only-' . uniqid()),
            'role_id' => $roleRow->id,
            'email_verified_at' => $verified ? now() : null,
        ]);
    }

    protected function makeSettings(): void
    {
        Setting::forceCreate(['email' => 'site@example.test', 'phone' => '000']);
    }
}
