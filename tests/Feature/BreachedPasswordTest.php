<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * A password known from a data breach cannot be used to register.
 *
 * The check is the k-anonymity range lookup: only the first five characters of
 * the password's SHA-1 hash are sent, and the answer is read locally. It runs
 * at registration only, it is the last password rule, and it fails open so a
 * third party being down never costs someone their account.
 */
class BreachedPasswordTest extends TestCase
{
    use RefreshDatabase, Support;

    /** A password these tests pretend is in a breach. */
    private const LEAKED = 'Another-Secret1';

    /** A password no breach reply here mentions. */
    private const CLEAN = 'Clean-Passw0rd-2026';

    protected function setUp(): void
    {
        parent::setUp();
        $this->makeSettings();
    }

    private function suffixOf(string $password): string
    {
        return strtoupper(substr(sha1($password), 5));
    }

    private function prefixOf(string $password): string
    {
        return strtoupper(substr(sha1($password), 0, 5));
    }

    private function register(array $overrides = [])
    {
        return $this->post('/register', array_merge([
            'name' => 'Nada Hassan',
            'email' => 'nada@example.test',
            'password' => self::LEAKED,
            'password_confirmation' => self::LEAKED,
        ], $overrides));
    }

    public function test_a_password_that_appears_in_a_breach_is_refused(): void
    {
        // the service answers with every suffix that shares the five character
        // prefix, ours among them, plus one padded entry with a zero count
        $this->fakeBreachService(
            $this->suffixOf(self::LEAKED).':4218'."\r\n".str_repeat('0', 35).':0'
        );

        $this->register()->assertSessionHasErrors([
            'password' => __('validation.breached_password', [], 'en'),
        ]);

        $this->assertDatabaseMissing('users', ['email' => 'nada@example.test']);
    }

    public function test_the_api_registration_refuses_it_too(): void
    {
        $this->fakeBreachService($this->suffixOf(self::LEAKED).':4218');

        $this->postJson('/api/register', [
            'name' => 'Nada Hassan',
            'email' => 'nada@example.test',
            'password' => self::LEAKED,
            'password_confirmation' => self::LEAKED,
        ])->assertStatus(422)->assertJsonValidationErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'nada@example.test']);
    }

    public function test_only_the_first_five_characters_of_the_hash_leave_the_server(): void
    {
        $prefix = $this->prefixOf(self::CLEAN);

        $this->register([
            'password' => self::CLEAN,
            'password_confirmation' => self::CLEAN,
        ])->assertSessionHasNoErrors();

        Http::assertSentCount(1);

        Http::assertSent(function (Request $request) use ($prefix) {
            $this->assertSame(
                'https://api.pwnedpasswords.com/range/'.$prefix,
                $request->url(),
                'the request carries the five character prefix and nothing else'
            );

            // padded replies cannot be used to work out which password was asked about
            $this->assertSame('true', $request->header('Add-Padding')[0] ?? null);

            // neither the password nor the rest of its hash is in the request
            $sent = $request->url().$request->body();
            $this->assertStringNotContainsString(self::CLEAN, $sent);
            $this->assertStringNotContainsString($this->suffixOf(self::CLEAN), $sent);

            return true;
        });

        $this->assertDatabaseHas('users', ['email' => 'nada@example.test']);
    }

    public function test_a_padded_entry_with_a_zero_count_is_not_a_breach(): void
    {
        $this->fakeBreachService($this->suffixOf(self::CLEAN).':0');

        $this->register([
            'password' => self::CLEAN,
            'password_confirmation' => self::CLEAN,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'nada@example.test']);
    }

    public function test_the_password_is_accepted_when_the_service_answers_with_an_error(): void
    {
        $this->fakeBreachService('', 503);

        $this->register()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'nada@example.test']);
    }

    public function test_the_password_is_accepted_when_the_service_cannot_be_reached(): void
    {
        $this->breakBreachService();

        $this->register()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'nada@example.test']);
    }

    public function test_a_password_the_local_rules_already_refuse_costs_no_request(): void
    {
        $this->register([
            'password' => 'Short-p',
            'password_confirmation' => 'Short-p',
        ])->assertSessionHasErrors('password');

        // the breach check is last and bails, so a form filled with a password
        // that is too short cannot be used to make the server call the service
        Http::assertNothingSent();
    }

    public function test_changing_a_password_and_resetting_one_do_not_consult_the_service(): void
    {
        $student = $this->makeUser('student');
        $student->forceFill(['password' => Hash::make('Known-Passw0rd-2026')])->save();

        $this->actingAs($student)->post('/profile/update-password', [
            'current_password' => 'Known-Passw0rd-2026',
            'password' => 'Another-Passw0rd-2026',
            'password_confirmation' => 'Another-Passw0rd-2026',
        ])->assertSessionHasNoErrors();

        auth()->logout();

        $token = Password::broker()->createToken($student);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $student->email,
            'password' => 'Reset-Passw0rd-2026',
            'password_confirmation' => 'Reset-Passw0rd-2026',
        ])->assertSessionHasNoErrors();

        // the rule is on registration only: an existing account can still set
        // the password it wants
        Http::assertNothingSent();
    }

    public function test_the_message_follows_the_page_language(): void
    {
        $this->fakeBreachService($this->suffixOf(self::LEAKED).':12');

        $this->from('/')->get('/lang/set/ar')->assertRedirect();

        $this->register()->assertSessionHasErrors([
            'password' => __('validation.breached_password', [], 'ar'),
        ]);

        $this->assertNotSame(
            __('validation.breached_password', [], 'ar'),
            __('validation.breached_password', [], 'en')
        );
    }
}
