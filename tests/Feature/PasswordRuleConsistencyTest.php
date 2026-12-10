<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Support\PasswordRules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * Every entry point that sets a password has to enforce the same minimum.
 *
 * The rules used to be written out at each place: admin creation and the console
 * command asked for 12 characters, the profile page and the Fortify screens
 * accepted 8, so the same app answered two different things depending on which
 * form you used.
 */
class PasswordRuleConsistencyTest extends TestCase
{
    use RefreshDatabase, Support;

    /** 11 characters, one below the shared minimum. */
    private const SHORT = 'Short-pass1';

    /** 18 characters, above the shared minimum. */
    private const GOOD = 'Good-Passw0rd-2026';

    protected function setUp(): void
    {
        parent::setUp();
        $this->makeSettings();
    }

    public function test_the_minimum_is_twelve_and_every_entry_point_uses_the_shared_rules(): void
    {
        $this->assertSame(12, PasswordRules::MIN);

        $places = [
            'app/Http/Controllers/Admin/AdminController.php',
            'app/Http/Controllers/Admin/AdminProfileController.php',
            'app/Actions/Fortify/PasswordValidationRules.php',
            'app/Console/Commands/CreateLocalAdmin.php',
        ];

        foreach ($places as $place) {
            $source = file_get_contents(base_path($place));
            $this->assertStringContainsString('PasswordRules::rules()', $source, $place.' does not use the shared password rules');
        }
    }

    public function test_admin_creation_rejects_a_password_below_the_minimum(): void
    {
        $superadmin = $this->makeUser('superadmin');
        $adminRole = Role::firstOrCreate(['name' => 'admin']);

        $this->actingAs($superadmin)->post('/dashboard/admins/store', [
            'name' => 'New Admin',
            'email' => 'short.admin@example.test',
            'password' => self::SHORT,
            'password_confirmation' => self::SHORT,
            'role_id' => $adminRole->id,
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'short.admin@example.test']);

        $this->actingAs($superadmin)->post('/dashboard/admins/store', [
            'name' => 'New Admin',
            'email' => 'good.admin@example.test',
            'password' => self::GOOD,
            'password_confirmation' => self::GOOD,
            'role_id' => $adminRole->id,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'good.admin@example.test']);
    }

    public function test_registration_rejects_a_password_below_the_minimum(): void
    {
        $this->post('/register', [
            'name' => 'Short Student',
            'email' => 'short.student@example.test',
            'password' => self::SHORT,
            'password_confirmation' => self::SHORT,
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'short.student@example.test']);

        $this->post('/register', [
            'name' => 'Good Student',
            'email' => 'good.student@example.test',
            'password' => self::GOOD,
            'password_confirmation' => self::GOOD,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'good.student@example.test']);
    }

    public function test_api_registration_uses_the_same_minimum(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Short Api',
            'email' => 'short.api@example.test',
            'password' => self::SHORT,
            'password_confirmation' => self::SHORT,
        ])->assertStatus(422)->assertJsonValidationErrors('password');

        $this->postJson('/api/register', [
            'name' => 'Good Api',
            'email' => 'good.api@example.test',
            'password' => self::GOOD,
            'password_confirmation' => self::GOOD,
        ])->assertStatus(201);
    }

    public function test_password_reset_uses_the_same_minimum(): void
    {
        $user = $this->makeUser('student');
        $token = Password::broker()->createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => self::SHORT,
            'password_confirmation' => self::SHORT,
        ])->assertSessionHasErrors('password');

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => self::GOOD,
            'password_confirmation' => self::GOOD,
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check(self::GOOD, $user->fresh()->password));
    }

    public function test_the_profile_password_change_uses_the_same_minimum(): void
    {
        $admin = $this->makeUser('admin');
        $admin->forceFill(['password' => Hash::make('Known-Passw0rd-2026')])->save();

        $this->actingAs($admin)->post('/dashboard/profile/update-password', [
            'current_password' => 'Known-Passw0rd-2026',
            'password' => self::SHORT,
            'password_confirmation' => self::SHORT,
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('Known-Passw0rd-2026', $admin->fresh()->password));

        $this->actingAs($admin)->post('/dashboard/profile/update-password', [
            'current_password' => 'Known-Passw0rd-2026',
            'password' => self::GOOD,
            'password_confirmation' => self::GOOD,
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check(self::GOOD, $admin->fresh()->password));
    }
}
