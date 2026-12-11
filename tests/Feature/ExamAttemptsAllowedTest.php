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
    }
}
