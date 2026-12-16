<?php

namespace Tests\Feature;

use App\Models\Cat;
use App\Models\Exam;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The two things a demo must not do to its visitors: wipe the exam they are
 * sitting, and let one of them change the password everyone signs in with.
 */
class DemoSafetyTest extends TestCase
{
    use RefreshDatabase, Support;

    private function startDemo(): void
    {
        config(['demo.enabled' => true]);
        $this->makeSettings();
        $this->artisan('skills-hub:demo-seed')->assertExitCode(0);
    }

    private function demoStudent(): User
    {
        return User::where('email', config('demo.accounts.student.email'))->firstOrFail();
    }

    private function openAttempt(\DateTimeInterface $startedAt): void
    {
        DB::table('exam_user')->insert([
            'user_id' => $this->demoStudent()->id,
            'exam_id' => Exam::firstOrFail()->id,
            'status' => 'opened',
            'started_at' => $startedAt,
            'attempts_used' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_the_reset_waits_for_an_attempt_that_is_still_running(): void
    {
        $this->startDemo();
        $this->openAttempt(now());
        Cat::create(['name' => json_encode(['en' => 'Visitor cat', 'ar' => 'تصنيف الزائر'])]);

        $this->artisan('skills-hub:demo-reset')->assertExitCode(0);

        $this->assertDatabaseHas('cats', ['name' => json_encode(['en' => 'Visitor cat', 'ar' => 'تصنيف الزائر'])]);
        $this->assertDatabaseCount('exam_user', 1);
        $this->assertDatabaseCount('exams', 1);
    }

    public function test_an_attempt_whose_time_ran_out_does_not_hold_the_reset_back(): void
    {
        $this->startDemo();
        // the seeded exam lasts ten minutes, so this one is over
        $this->openAttempt(now()->subMinutes(11));
        Cat::create(['name' => json_encode(['en' => 'Visitor cat', 'ar' => 'تصنيف الزائر'])]);

        $this->artisan('skills-hub:demo-reset')->assertExitCode(0);

        $this->assertDatabaseMissing('cats', ['name' => json_encode(['en' => 'Visitor cat', 'ar' => 'تصنيف الزائر'])]);
        $this->assertDatabaseCount('exam_user', 0);
    }

    public function test_the_exam_page_says_the_demo_is_reset_on_a_clock(): void
    {
        $this->startDemo();

        $this->get('/exams/show/' . Exam::firstOrFail()->id)
            ->assertOk()
            ->assertSee(__('web.demoResetNote', ['minutes' => config('demo.reset_minutes')]));
    }

    public function test_a_normal_installation_says_nothing_about_a_reset(): void
    {
        config(['demo.enabled' => false]);
        $this->makeSettings();
        $this->app->instance('env', 'local');
        $this->seed(\Database\Seeders\LocalDemoSeeder::class);

        $this->get('/exams/show/' . Exam::firstOrFail()->id)
            ->assertOk()
            ->assertDontSee('exam-demo-note', false);
    }

    public function test_a_demo_account_has_no_password_or_token_controls(): void
    {
        $this->startDemo();

        $page = $this->actingAs($this->demoStudent())->get('/profile')->assertOk();

        $page->assertSee(__('web.demoAccountNote'));
        $page->assertDontSee(__('web.changePassword'));
        $page->assertDontSee(__('web.apiTokensRevoke'));
    }

    public function test_the_demo_password_cannot_be_changed_through_the_endpoint_either(): void
    {
        $this->startDemo();
        $student = $this->demoStudent();
        $before = $student->password;

        $this->actingAs($student)->post('/profile/update-password', [
            'current_password' => config('demo.accounts.student.password'),
            'password' => 'a-brand-new-password',
            'password_confirmation' => 'a-brand-new-password',
        ])->assertStatus(403);

        $this->assertSame($before, $student->fresh()->password);
        $this->assertTrue(Hash::check(config('demo.accounts.student.password'), $student->fresh()->password));
    }

    public function test_the_demo_tokens_cannot_be_revoked_either(): void
    {
        $this->startDemo();
        $student = $this->demoStudent();
        $student->createToken('demo')->plainTextToken;

        $this->actingAs($student)->post('/profile/tokens/revoke')->assertStatus(403);

        $this->assertSame(1, $student->tokens()->count());
    }

    public function test_a_normal_installation_keeps_the_account_controls(): void
    {
        config(['demo.enabled' => false]);
        $this->makeSettings();
        $student = $this->makeUser('student');

        $page = $this->actingAs($student)->get('/profile')->assertOk();

        $page->assertSee(__('web.changePassword'));
        $page->assertDontSee(__('web.demoAccountNote'));
    }
}
