<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * A token used to be a password that never changed: once issued it worked until
 * someone deleted it, which is a long time for something that travels in a
 * header and gets stored on a phone.
 */
class SanctumTokenLifetimeTest extends TestCase
{
    use RefreshDatabase, Support;

    public function test_a_token_gets_thirty_days_and_no_more(): void
    {
        $this->assertSame(43200, (int) config('sanctum.expiration'), 'thirty days, in minutes');

        $student = $this->makeUser('student');
        $issued = $student->createToken('exam-api');

        // a fresh token authenticates: the exam does not exist, so the answer is
        // about the exam and not about the token
        $this->withHeader('Authorization', 'Bearer '.$issued->plainTextToken)
            ->getJson('/api/exams/show-questions/999999')
            ->assertNotFound();

        // the same token, thirty-one days older, is refused before the route runs
        DB::table('personal_access_tokens')
            ->where('id', $issued->accessToken->id)
            ->update(['created_at' => now()->subDays(31)]);

        // the resolved guard is kept for the whole test, so the first request's
        // user has to be let go before the second one can be judged on its token
        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$issued->plainTextToken)
            ->getJson('/api/exams/show-questions/999999')
            ->assertUnauthorized();
    }

    public function test_a_token_inside_its_lifetime_still_works_on_day_twenty_nine(): void
    {
        $student = $this->makeUser('student');
        $issued = $student->createToken('exam-api');

        DB::table('personal_access_tokens')
            ->where('id', $issued->accessToken->id)
            ->update(['created_at' => now()->subDays(29)]);

        $this->withHeader('Authorization', 'Bearer '.$issued->plainTextToken)
            ->getJson('/api/exams/show-questions/999999')
            ->assertNotFound();
    }
}
