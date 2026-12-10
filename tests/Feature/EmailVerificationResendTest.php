<?php

namespace Tests\Feature;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * The resend button on the verification page used to answer 500 when the mail
 * server refused the message, so the person had no idea what went wrong.
 */
class EmailVerificationResendTest extends TestCase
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

    public function test_a_refused_mail_sends_the_person_back_with_a_message()
    {
        $this->breakTheMailer();
        $student = $this->makeUser('student', false);

        $response = $this->actingAs($student)
            ->from('/email/verify')
            ->post('/email/verification-notification');

        $response->assertRedirect('/email/verify');
        $response->assertSessionHasErrors('email');
        $this->assertAuthenticatedAs($student);
    }

    public function test_the_verification_page_shows_the_failure_instead_of_a_500()
    {
        $this->breakTheMailer();
        $student = $this->makeUser('student', false);

        $this->actingAs($student)->from('/email/verify')->post('/email/verification-notification');

        $this->actingAs($student)->get('/email/verify')
            ->assertOk()
            ->assertSee(__('web.verificationMailFailed'))
            ->assertDontSee(__('web.verifMsg'));
    }

    public function test_the_message_follows_the_page_language()
    {
        $this->breakTheMailer();
        $student = $this->makeUser('student', false);
        $this->from('/')->get('/lang/set/ar')->assertRedirect();

        $this->actingAs($student)->from('/email/verify')->post('/email/verification-notification');

        $this->actingAs($student)->get('/email/verify')
            ->assertOk()
            ->assertSee(__('web.verificationMailFailed', [], 'ar'));
    }

    public function test_a_json_caller_gets_a_503_rather_than_a_500()
    {
        $this->breakTheMailer();
        $student = $this->makeUser('student', false);

        $this->actingAs($student)
            ->postJson('/email/verification-notification')
            ->assertStatus(503)
            ->assertJson(['message' => __('web.verificationMailFailed')]);
    }

    public function test_a_working_mailer_still_sends_the_link_and_says_so()
    {
        Notification::fake();
        $student = $this->makeUser('student', false);

        $this->actingAs($student)
            ->from('/email/verify')
            ->post('/email/verification-notification')
            ->assertRedirect('/email/verify')
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($student, VerifyEmail::class);

        $this->actingAs($student)->get('/email/verify')
            ->assertOk()
            ->assertSee(__('web.verificationLinkSent'));
    }

    public function test_a_verified_account_is_not_sent_another_link()
    {
        Notification::fake();
        $student = $this->makeUser('student');

        $this->actingAs($student)->post('/email/verification-notification')->assertRedirect();

        Notification::assertNothingSent();
    }
}
