<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * A role decides what an account can do, so it must never come from request
 * input. role_id is out of User::$fillable, every path that sets a role does it
 * through the relation, and these tests hold both ends of that: a role in the
 * body is ignored, and every legitimate way of assigning one still works.
 */
class RoleAssignmentTest extends TestCase
{
    use RefreshDatabase, Support;

    private function role(string $name): Role
    {
        return Role::firstOrCreate(['name' => $name]);
    }

    public function test_the_model_refuses_a_role_through_mass_assignment(): void
    {
        $superadmin = $this->role('superadmin');

        // the attribute is dropped on the floor: nothing in the array reaches the
        // column, and since role_id is a required foreign key the insert itself
        // would fail. That is the loud failure the guard is worth having.
        $user = new User([
            'name' => 'Mass Assigned',
            'email' => 'mass@example.test',
            'password' => Hash::make('a-long-password'),
            'role_id' => $superadmin->id,
        ]);

        $this->assertNull($user->role_id, 'a role has to be attached on purpose');
    }

    public function test_a_role_in_the_sign_up_body_is_ignored(): void
    {
        $superadmin = $this->role('superadmin');

        $this->post('/register', [
            'name' => 'Sneaky Student',
            'email' => 'sneaky@example.test',
            'password' => 'Str0ng-Passw0rd!',
            'password_confirmation' => 'Str0ng-Passw0rd!',
            'role_id' => $superadmin->id,
        ])->assertRedirect();

        $user = User::where('email', 'sneaky@example.test')->firstOrFail();
        $this->assertSame('student', $user->role->name);
    }

    public function test_a_role_in_the_api_sign_up_body_is_ignored(): void
    {
        $superadmin = $this->role('superadmin');

        $this->postJson('/api/register', [
            'name' => 'Sneaky Api',
            'email' => 'sneaky.api@example.test',
            'password' => 'Str0ng-Passw0rd!',
            'password_confirmation' => 'Str0ng-Passw0rd!',
            'role_id' => $superadmin->id,
        ])->assertStatus(201);

        $user = User::where('email', 'sneaky.api@example.test')->firstOrFail();
        $this->assertSame('student', $user->role->name);
    }

    public function test_creating_an_admin_still_assigns_the_chosen_role(): void
    {
        $superadmin = $this->makeUser('superadmin');
        $adminRole = $this->role('admin');

        $this->actingAs($superadmin)->post('/dashboard/admins/store', [
            'name' => 'New Admin',
            'email' => 'new.admin@example.test',
            'password' => 'a-long-admin-password',
            'password_confirmation' => 'a-long-admin-password',
            'role_id' => $adminRole->id,
        ])->assertRedirect(url('dashboard/admins'));

        $user = User::where('email', 'new.admin@example.test')->firstOrFail();
        $this->assertSame('admin', $user->role->name);
    }

    public function test_the_admin_form_still_cannot_hand_out_a_student_role(): void
    {
        $superadmin = $this->makeUser('superadmin');
        $studentRole = $this->role('student');
        $this->role('admin');

        $this->actingAs($superadmin)->post('/dashboard/admins/store', [
            'name' => 'Wrong Role',
            'email' => 'wrong.role@example.test',
            'password' => 'a-long-admin-password',
            'password_confirmation' => 'a-long-admin-password',
            'role_id' => $studentRole->id,
        ])->assertSessionHasErrors('role_id');

        $this->assertDatabaseMissing('users', ['email' => 'wrong.role@example.test']);
    }

    public function test_promoting_and_demoting_still_change_the_role(): void
    {
        $superadmin = $this->makeUser('superadmin');
        $admin = $this->makeUser('admin');

        $this->actingAs($superadmin)->post('/dashboard/admins/promote/'.$admin->id)->assertRedirect();
        $this->assertSame('superadmin', $admin->fresh()->role->name);

        $this->actingAs($superadmin)->post('/dashboard/admins/demote/'.$admin->id)->assertRedirect();
        $this->assertSame('admin', $admin->fresh()->role->name);
    }

    public function test_every_new_account_ends_up_with_a_role_row(): void
    {
        // role_id is a required foreign key: a sign-up that lost it would not
        // insert at all, which is what would have happened if the column had been
        // dropped from $fillable without touching the code that sets it
        $this->post('/register', [
            'name' => 'Plain Student',
            'email' => 'plain@example.test',
            'password' => 'Str0ng-Passw0rd!',
            'password_confirmation' => 'Str0ng-Passw0rd!',
        ])->assertRedirect();

        $this->assertNotNull(User::where('email', 'plain@example.test')->firstOrFail()->role_id);
    }
}
