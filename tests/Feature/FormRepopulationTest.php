<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The public and auth forms must hand back what the visitor typed when the
 * server rejects a submission, and their inputs must be marked required in the
 * markup. Synthetic values only.
 */
class FormRepopulationTest extends TestCase
{
    use RefreshDatabase, Support;

    protected function setUp(): void
    {
        parent::setUp();
        $this->makeSettings();
    }

    public function test_failed_registration_hands_back_the_typed_name_and_email()
    {
        $this->post('/register', [
            'name' => 'Noura Saad',
            'email' => 'noura@example.test',
            'password' => 'first-password',
            'password_confirmation' => 'second-password',
        ])->assertSessionHasErrors('password');

        $response = $this->get('/register');
        $response->assertOk();
        $response->assertSee('value="Noura Saad"', false);
        $response->assertSee('value="noura@example.test"', false);
        $response->assertDontSee('value="first-password"', false);
        $response->assertDontSee('value="second-password"', false);
    }

    public function test_failed_login_hands_back_the_typed_email()
    {
        $this->makeUser('student');

        $this->post('/login', [
            'email' => 'someone@example.test',
            'password' => 'not-the-password',
        ])->assertSessionHasErrors();

        $response = $this->get('/login');
        $response->assertOk();
        $response->assertSee('value="someone@example.test"', false);
        $response->assertDontSee('value="not-the-password"', false);
    }

    public function test_failed_forgot_password_hands_back_the_typed_email()
    {
        $this->post('/forgot-password', ['email' => 'not-an-email'])
            ->assertSessionHasErrors('email');

        $response = $this->get('/forgot-password');
        $response->assertOk();
        $response->assertSee('value="not-an-email"', false);
    }

    public function test_failed_contact_message_hands_back_every_typed_value()
    {
        $longBody = str_repeat('a', 5001);

        $this->post('/contact/message/send', [
            'name' => 'Noura Saad',
            'email' => 'noura@example.test',
            'subject' => 'A subject',
            'body' => $longBody,
        ])->assertSessionHasErrors('body');

        $response = $this->get('/contact');
        $response->assertOk();
        $response->assertSee('value="Noura Saad"', false);
        $response->assertSee('value="noura@example.test"', false);
        $response->assertSee('value="A subject"', false);
        $response->assertSee('>' . $longBody . '</textarea>', false);
    }

    public function test_failed_password_reset_hands_back_the_typed_email()
    {
        $this->post('/reset-password', [
            'token' => 'a-reset-token',
            'email' => 'noura@example.test',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('email');

        $response = $this->get('/reset-password/a-reset-token');
        $response->assertOk();
        $response->assertSee('value="noura@example.test"', false);
        $response->assertDontSee('value="short"', false);
    }

    public function test_auth_form_inputs_are_required()
    {
        $expected = [
            '/register' => 4,
            '/login' => 2,
            '/forgot-password' => 1,
            '/reset-password/a-reset-token' => 3,
        ];

        foreach ($expected as $url => $count) {
            $response = $this->get($url);
            $response->assertOk();

            preg_match_all('/<input\b[^>]*>/i', $response->getContent(), $matches);
            $editable = array_values(array_filter($matches[0], function ($tag) {
                return stripos($tag, 'type="hidden"') === false
                    && stripos($tag, 'type="checkbox"') === false
                    && stripos($tag, 'type="radio"') === false;
            }));
            $required = array_values(array_filter($editable, function ($tag) {
                return preg_match('/\brequired\b/', $tag) === 1;
            }));

            $this->assertCount($count, $editable, 'editable inputs on ' . $url);
            $this->assertCount($count, $required, 'required inputs on ' . $url);
        }
    }
}
