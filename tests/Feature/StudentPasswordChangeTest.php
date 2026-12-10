<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * A student changes their own password from the web profile page.
 *
 * The current password has to be given and checked, the new one goes through the
 * shared rule (12 characters, confirmed), and after the change the old password
 * must stop working.
 */
class StudentPasswordChangeTest extends TestCase
{
    use RefreshDatabase, Support;

    private const OLD = 'Known-Passw0rd-2026';

    private const NEW = 'Another-Passw0rd-2026';

    private const SHORT = 'Short-p';

    protected function setUp(): void
    {
        parent::setUp();
        $this->makeSettings();
    }

    /** @var User */
    private $studentUser;

    private function student(): User
    {
        $student = $this->makeUser('student');
        $student->forceFill(['password' => Hash::make(self::OLD)])->save();
        $this->studentUser = $student;

        return $student;
    }

    private function change(array $fields)
    {
        if ($this->studentUser === null) {
            $this->student();
        }

        return $this->actingAs($this->studentUser)->post('/profile/update-password', $fields);
    }

    public function test_the_profile_page_carries_the_form_with_required_fields(): void
    {
        $page = $this->actingAs($this->student())->get('/profile');

        $page->assertOk();
        $page->assertSee('profile/update-password', false);
        $page->assertSee('name="current_password"', false);
        $page->assertSee('name="password"', false);
        $page->assertSee('name="password_confirmation"', false);

        // every field is marked required in the markup, the way the rest of the app does it
        foreach (['current_password', 'new_password', 'confirm_password'] as $id) {
            $this->assertStringContainsString('id="'.$id.'"', $page->getContent());
        }

        $this->assertSame(3, substr_count($page->getContent(), 'required>'));
    }

    public function test_a_wrong_current_password_is_refused(): void
    {
        $this->change([
            'current_password' => 'not-the-current-one',
            'password' => self::NEW,
            'password_confirmation' => self::NEW,
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check(self::OLD, $this->studentUser->fresh()->password));
    }

    public function test_a_password_below_the_shared_minimum_is_refused(): void
    {
        $this->change([
            'current_password' => self::OLD,
            'password' => self::SHORT,
            'password_confirmation' => self::SHORT,
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check(self::OLD, $this->studentUser->fresh()->password));
    }

    public function test_a_mismatched_confirmation_is_refused(): void
    {
        $this->change([
            'current_password' => self::OLD,
            'password' => self::NEW,
            'password_confirmation' => self::NEW.'x',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check(self::OLD, $this->studentUser->fresh()->password));
    }

    public function test_the_password_changes_and_the_old_one_stops_working(): void
    {
        $this->change([
            'current_password' => self::OLD,
            'password' => self::NEW,
            'password_confirmation' => self::NEW,
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $student = $this->studentUser->fresh();
        $this->assertTrue(Hash::check(self::NEW, $student->password));
        $this->assertFalse(Hash::check(self::OLD, $student->password));

        // the old password no longer signs in, the new one does
        auth()->logout();

        $this->post('/login', ['email' => $student->email, 'password' => self::OLD])
            ->assertSessionHasErrors();
        $this->assertGuest();

        $this->post('/login', ['email' => $student->email, 'password' => self::NEW])
            ->assertSessionHasNoErrors();
        $this->assertAuthenticated();
    }

    public function test_an_admin_cannot_use_the_student_route(): void
    {
        $admin = $this->makeUser('admin');
        $admin->forceFill(['password' => Hash::make(self::OLD)])->save();

        // the student middleware answers an admin on this route with a 404, so
        // the admin's own profile change stays the only way in for them
        $this->actingAs($admin)->post('/profile/update-password', [
            'current_password' => self::OLD,
            'password' => self::NEW,
            'password_confirmation' => self::NEW,
        ])->assertNotFound();

        $this->assertTrue(Hash::check(self::OLD, $admin->fresh()->password));
    }
}
