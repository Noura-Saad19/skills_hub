<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Tokens expire, so a client needs a way to get a new one without registering
 * again. The endpoint answers a wrong password and an unknown address the same
 * way, so it cannot be used to find out who has an account.
 */
class ApiLoginTest extends TestCase
{
    use RefreshDatabase, Support;

    /** makeUser gives every fixture a random password, so this test sets one */
    private function withPassword($user, string $password = 'Test-Passw0rd!'): void
    {
        $user->forceFill(['password' => Hash::make($password)])->save();
    }

    public function test_the_right_password_returns_a_token_that_works(): void
    {
        $student = $this->makeUser('student');
        $this->withPassword($student);

        $response = $this->postJson('/api/login', [
            'email' => $student->email,
            'password' => 'Test-Passw0rd!',
        ])->assertOk()->assertJsonStructure(['token']);

        $this->assertSame(1, $student->tokens()->count());

        // the exam does not exist: a 404 means the token authenticated, a 401 would not
        $this->withHeader('Authorization', 'Bearer '.$response->json('token'))
            ->getJson('/api/exams/show-questions/999999')
            ->assertNotFound();
    }

    public function test_a_wrong_password_and_an_unknown_address_answer_the_same_way(): void
    {
        $student = $this->makeUser('student');
        $this->withPassword($student);

        $wrongPassword = $this->postJson('/api/login', [
            'email' => $student->email,
            'password' => 'not-the-password',
        ])->assertStatus(422);

        $unknownAddress = $this->postJson('/api/login', [
            'email' => 'nobody@example.test',
            'password' => 'not-the-password',
        ])->assertStatus(422);

        $this->assertSame(
            $wrongPassword->json('errors.email'),
            $unknownAddress->json('errors.email'),
            'the two answers must not be distinguishable'
        );
        $this->assertSame(0, $student->tokens()->count());
    }

    public function test_the_endpoint_is_rate_limited(): void
    {
        $student = $this->makeUser('student');
        $this->withPassword($student);

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/login', ['email' => $student->email, 'password' => 'wrong']);
        }

        $this->postJson('/api/login', ['email' => $student->email, 'password' => 'Test-Passw0rd!'])
            ->assertStatus(429);
    }

    public function test_the_fields_are_required(): void
    {
        $this->postJson('/api/login', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }
}
