<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Sign-up and password-reset posts used to be unlimited: every registration sent
 * a verification email to any address a script named, as fast as it could ask.
 */
class AuthThrottleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('auth-throttle|register|127.0.0.1');
        RateLimiter::clear('auth-throttle|forgot-password|127.0.0.1');
    }

    public function test_registrations_from_one_address_stop_after_thirty_an_hour(): void
    {
        // each attempt is rejected by validation, which is all a script needs to
        // get: the limit counts the ask, not the account it would have created
        for ($i = 0; $i < 30; $i++) {
            $this->post('/register', [])->assertSessionHasErrors('name');
        }

        $blocked = $this->post('/register', [
            'name' => 'Late Student',
            'email' => 'late@example.test',
            'password' => 'Str0ng-Passw0rd!',
            'password_confirmation' => 'Str0ng-Passw0rd!',
        ]);

        $blocked->assertRedirect();
        $blocked->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Too many attempts',
            session('errors')->first('email'),
            'the block is explained, not a bare 429 page'
        );
        $this->assertDatabaseMissing('users', ['email' => 'late@example.test']);
    }

    public function test_asking_for_a_reset_link_stops_after_five_a_minute(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/forgot-password', ['email' => 'nobody'.$i.'@example.test']);
        }

        $blocked = $this->post('/forgot-password', ['email' => 'someone@example.test']);
        $blocked->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many attempts', session('errors')->first('email'));
    }

    public function test_a_normal_sign_up_still_goes_through(): void
    {
        $this->post('/register', [
            'name' => 'New Student',
            'email' => 'fresh@example.test',
            'password' => 'Str0ng-Passw0rd!',
            'password_confirmation' => 'Str0ng-Passw0rd!',
        ])->assertRedirect();

        $this->assertNotNull(User::where('email', 'fresh@example.test')->first());
    }
}
