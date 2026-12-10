<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Registration creates the account before it sends the verification email. A mail
 * server that refuses the message used to leave the account in the database and
 * answer the browser with a 500, so the person could neither sign in nor register
 * again with the same address.
 */
class RegistrationMailFailureTest extends TestCase
{
    use RefreshDatabase, Support;

    protected function setUp(): void
    {
        parent::setUp();
        $this->makeSettings();
    }

    private function breakTheMailer()
    {
        // nothing listens on port 1, so the transport refuses the connection at once
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 1,
            'mail.mailers.smtp.username' => null,
            'mail.mailers.smtp.password' => null,
            'mail.mailers.smtp.encryption' => null,
        ]);
    }

    private function register($email = 'new.student@example.test')
    {
        return $this->post('/register', [
            'name' => 'New Student',
            'email' => $email,
            'password' => 'Student-Pass-2026',
            'password_confirmation' => 'Student-Pass-2026',
        ]);
    }

    public function test_a_mail_server_that_refuses_the_message_does_not_fail_the_signup()
    {
        $this->breakTheMailer();

        $response = $this->register();

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'new.student@example.test']);
        $this->assertAuthenticated();
    }

    public function test_the_account_is_usable_after_a_failed_verification_email()
    {
        $this->breakTheMailer();
        $this->register();

        $user = User::where('email', 'new.student@example.test')->first();
        $this->assertNotNull($user);
        $this->assertNull($user->email_verified_at);

        // the student still reaches the verification notice, not a 404 or a login loop
        $this->get('/profile')->assertRedirect();
        $this->assertStringContainsString('/email/verify', $this->get('/profile')->headers->get('Location'));
    }

    public function test_registration_creates_the_student_role_when_the_seeder_was_not_run()
    {
        Notification::fake();
        $this->assertSame(0, \App\Models\Role::count());

        $this->register()->assertRedirect();

        $user = User::where('email', 'new.student@example.test')->first();
        $this->assertNotNull($user);
        $this->assertSame('student', \App\Models\Role::find($user->role_id)->name);
    }

    public function test_a_working_mailer_still_sends_the_verification_email()
    {
        Notification::fake();

        $this->register()->assertRedirect();

        $user = User::where('email', 'new.student@example.test')->first();
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_the_failure_is_reported_to_the_log()
    {
        $this->breakTheMailer();

        $reported = [];
        $this->app->make(\Illuminate\Contracts\Debug\ExceptionHandler::class)
            ->reportable(function (\Throwable $e) use (&$reported) {
                $reported[] = get_class($e);
            });

        $this->register()->assertRedirect();

        $this->assertNotEmpty($reported, 'a refused verification email should still be reported');
    }
}
