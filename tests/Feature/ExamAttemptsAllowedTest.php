<?php

namespace Tests\Feature;

use App\Models\Exam;
use Database\Seeders\LocalDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * How many attempts an exam allows, and who can end one.
 *
 * One attempt is the default and the rule the app already had. The setting moves
 * it to the exam form, and the count is enforced on start, so a student cannot
 * reach a second attempt the exam does not allow. Closing and reopening stay with
 * the admin: an attempt the admin closed is a hold, not a spent attempt.
 */
class ExamAttemptsAllowedTest extends TestCase
{
    use RefreshDatabase, Support;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance('env', 'local');
        $this->seed(LocalDemoSeeder::class);
        $this->app->instance('env', 'testing');
    }

    public function test_an_exam_allows_one_attempt_unless_the_admin_says_otherwise(): void
    {
        $this->assertSame(1, (int) Exam::findOrFail(1)->attempts_allowed);

        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1')->assertRedirect('/exams/questions/1');
        $this->actingAs($student)->post('/exams/submit/1', ['answers' => [1 => 2]]);

        $this->actingAs($student)->post('/exams/start/1')->assertRedirect('/exams/show/1');
        $this->assertDatabaseHas('exam_user', [
            'user_id' => $student->id, 'status' => 'closed', 'attempts_used' => 1,
        ]);
        $this->assertDatabaseCount('exam_user', 1);
    }

    public function test_a_second_attempt_starts_with_a_full_clock_and_no_answers(): void
    {
        Exam::findOrFail(1)->update(['attempts_allowed' => 2]);
        $student = $this->makeUser('student');

        $this->actingAs($student)->post('/exams/start/1');
        $this->travel(4)->minutes();
        $this->actingAs($student)->postJson('/exams/answer/1', ['question_id' => 1, 'choice' => 3]);
        $this->actingAs($student)->post('/exams/submit/1', ['answers' => [1 => 3]]);
        $this->travel(2)->minutes();

        $this->actingAs($student)->post('/exams/start/1')->assertRedirect('/exams/questions/1');
        $this->assertDatabaseHas('exam_user', [
            'user_id' => $student->id, 'status' => 'opened', 'score' => null,
            'time_mins' => null, 'attempts_used' => 2,
        ]);
        $this->assertDatabaseCount('exam_answers', 0);

        // the clock starts again from the full duration, not from what was left
        Sanctum::actingAs($student);
        $this->postJson('/api/exams/start/1')->assertOk()->assertJsonPath('remaining', 600);

        // the second attempt is the last one this exam allows
        $this->actingAs($student, 'web')->post('/exams/submit/1', ['answers' => [1 => 3]]);
        $this->actingAs($student, 'web')->post('/exams/start/1')->assertRedirect('/exams/show/1');
    }

    public function test_an_attempt_the_admin_closed_stays_closed_whatever_the_allowance(): void
    {
        Exam::findOrFail(1)->update(['attempts_allowed' => 3]);
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1');

        $this->actingAs($this->makeUser('admin'))
            ->post('/dashboard/students/close-exam/'.$student->id.'/1');

        $this->actingAs($student)->post('/exams/start/1')->assertRedirect('/exams/show/1');
        $this->assertDatabaseHas('exam_user', [
            'user_id' => $student->id, 'status' => 'closed', 'admin_closed' => true, 'attempts_used' => 1,
        ]);
    }

    public function test_reopening_gives_exactly_one_more_attempt(): void
    {
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1');
        $this->actingAs($student)->post('/exams/submit/1', ['answers' => [1 => 2]]);

        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->post('/dashboard/students/open-exam/'.$student->id.'/1');

        $this->actingAs($student)->post('/exams/start/1')->assertRedirect('/exams/questions/1');
        $this->actingAs($student)->post('/exams/submit/1', ['answers' => [1 => 2]]);

        // the reopened attempt is spent: a third start needs the admin again
        $this->actingAs($student)->post('/exams/start/1')->assertRedirect('/exams/show/1');
    }

    public function test_pass_locks_self_service_retake_by_default_in_web_and_api(): void
    {
        $exam = Exam::findOrFail(1);
        $this->assertTrue($exam->lock_after_pass);
        $exam->update(['attempts_allowed' => 3]);
        $student = $this->makeUser('student');

        $this->actingAs($student)->post('/exams/start/1')->assertRedirect('/exams/questions/1');
        $this->post('/exams/submit/1', ['answers' => [1 => 2, 2 => 3, 3 => 1]])->assertRedirect('/exams/result/1');
        $this->post('/exams/start/1')->assertRedirect('/exams/show/1');
        $this->get('/exams/show/1')->assertOk()->assertSee(__('web.examPassRequiresAdmin'))
            ->assertDontSee('exams/start/1', false);
        $this->get('/exams/result/1')->assertOk()->assertDontSee(__('web.keyAfterLastAttempt'));

        Sanctum::actingAs($student);
        $this->postJson('/api/exams/start/1')->assertStatus(409)->assertJsonPath('state', 'submitted');
        $this->assertDatabaseHas('exam_user', [
            'user_id' => $student->id, 'exam_id' => 1, 'score' => 100, 'attempts_used' => 1,
        ]);
    }

    public function test_a_pass_on_timeout_locks_the_next_start_even_when_that_request_grades_it(): void
    {
        Exam::findOrFail(1)->update(['attempts_allowed' => 3]);
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1')->assertRedirect('/exams/questions/1');
        $this->postJson('/exams/answer/1', ['question_id' => 1, 'choice' => 2])->assertOk();
        $this->postJson('/exams/answer/1', ['question_id' => 2, 'choice' => 3])->assertOk();
        $this->travel(11)->minutes();

        $this->post('/exams/start/1')->assertRedirect('/exams/show/1');
        $this->get('/exams/show/1')->assertOk()->assertSee(__('web.examPassRequiresAdmin'));
        $this->assertDatabaseHas('exam_user', [
            'user_id' => $student->id, 'exam_id' => 1, 'status' => 'closed', 'time_up' => true, 'attempts_used' => 1,
        ]);
    }

    public function test_admin_reopen_overrides_the_pass_lock_for_exactly_one_attempt(): void
    {
        Exam::findOrFail(1)->update(['attempts_allowed' => 3]);
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1');
        $this->post('/exams/submit/1', ['answers' => [1 => 2, 2 => 3, 3 => 1]]);

        $url = '/dashboard/students/open-exam/'.$student->id.'/1';
        $this->post($url)->assertNotFound();
        $this->actingAs($this->makeUser('admin'))->post($url)->assertRedirect();
        $this->assertDatabaseHas('exam_user', [
            'user_id' => $student->id, 'exam_id' => 1, 'score' => 100, 'attempts_used' => 2,
            'status' => 'opened', 'started_at' => null, 'review' => null,
        ]);

        $this->actingAs($student)->post('/exams/start/1')->assertRedirect('/exams/questions/1');
        $this->assertDatabaseHas('exam_user', [
            'user_id' => $student->id, 'exam_id' => 1, 'score' => null, 'attempts_used' => 3,
        ]);
        $this->post('/exams/submit/1', ['answers' => [1 => 3]]);
        $this->post('/exams/start/1')->assertRedirect('/exams/show/1');
    }

    public function test_an_exam_with_the_pass_lock_off_allows_a_retake_after_pass_within_its_cap(): void
    {
        Exam::findOrFail(1)->update(['attempts_allowed' => 2, 'lock_after_pass' => false]);
        $student = $this->makeUser('student');
        Sanctum::actingAs($student);
        $this->postJson('/api/exams/start/1')->assertOk();
        $this->postJson('/api/exams/submit/1', ['answers' => [1 => 2, 2 => 3, 3 => 1]])->assertOk()->assertJsonPath('score', 100);
        $this->postJson('/api/exams/start/1')->assertOk();
        $this->postJson('/api/exams/submit/1', ['answers' => [1 => 2, 2 => 3, 3 => 1]])->assertOk();
        $this->postJson('/api/exams/start/1')->assertStatus(409);
    }

    public function test_the_admin_form_sets_the_allowance_and_refuses_a_zero(): void
    {
        $exam = Exam::findOrFail(1);
        $payload = [
            'name_en' => $exam->name('en'),
            'name_ar' => $exam->name('ar'),
            'skill_id' => $exam->skill_id,
            'desc_en' => $exam->desc('en'),
            'desc_ar' => $exam->desc('ar'),
            'difficulty' => $exam->difficulty,
            'duration_mins' => $exam->duration_mins,
        ];
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post('/dashboard/exams/update/'.$exam->id, $payload + ['attempts_allowed' => 0])
            ->assertSessionHasErrors('attempts_allowed');
        $this->assertSame(1, (int) $exam->fresh()->attempts_allowed);

        $this->actingAs($admin)->post('/dashboard/exams/update/'.$exam->id, $payload + ['attempts_allowed' => 3]);
        $this->assertSame(3, (int) $exam->fresh()->attempts_allowed);

        // a form that does not carry the field leaves the setting alone
        $this->actingAs($admin)->post('/dashboard/exams/update/'.$exam->id, $payload);
        $this->assertSame(3, (int) $exam->fresh()->attempts_allowed);

        $this->actingAs($admin)->post('/dashboard/exams/update/'.$exam->id, $payload + ['lock_after_pass' => 'nope'])
            ->assertSessionHasErrors('lock_after_pass');
        $this->assertTrue($exam->fresh()->lock_after_pass);
        $this->post('/dashboard/exams/update/'.$exam->id, $payload + ['lock_after_pass' => '0'])->assertRedirect();
        $this->assertFalse($exam->fresh()->lock_after_pass);
        $this->post('/dashboard/exams/update/'.$exam->id, $payload)->assertRedirect();
        $this->assertFalse($exam->fresh()->lock_after_pass);
        $this->post('/dashboard/exams/update/'.$exam->id, $payload + ['lock_after_pass' => '1'])->assertRedirect();
        $this->assertTrue($exam->fresh()->lock_after_pass);
    }
}
