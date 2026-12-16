<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Services\ExamAttempts;
use Database\Seeders\LocalDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * What a student sees when a submission is refused, and before it is sent.
 *
 * Submitting used to be one silent click: a refused submission came back to the
 * same page with nothing on it, so a rejection read as a button that does
 * nothing, and the validation error was never shown anywhere.
 */
class ExamSubmitFeedbackTest extends TestCase
{
    use RefreshDatabase, Support;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance('env', 'local');
        $this->seed(LocalDemoSeeder::class);
        $this->app->instance('env', 'testing');
    }

    public function test_submitting_with_no_answers_says_what_is_wrong(): void
    {
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1');

        $response = $this->actingAs($student)->post('/exams/submit/1', []);

        // validation sends the student back with the error in the session; what
        // matters is that the page they land on shows it
        $response->assertSessionHasErrors('answers');

        $this->actingAs($student)->get('/exams/questions/1')
            ->assertOk()
            ->assertSee('alert-danger', false)
            ->assertSee('answers');
    }

    public function test_a_submission_after_the_clock_ran_out_lands_on_the_graded_result(): void
    {
        $exam = Exam::findOrFail(1);
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1');

        $this->travel($exam->duration_mins + 5)->minutes();
        $this->actingAs($student)->get('/exams/show/1');

        $response = $this->actingAs($student)->post('/exams/submit/1', ['answers' => [1 => 2]]);

        // the answers saved before the clock stopped were graded, so a late form
        // is answered with that result instead of a page that only says it ended
        $response->assertRedirect(url('/exams/result/1'));
        $this->get('/exams/result/1')->assertOk()->assertSee(__('web.resultTimeUp'));
    }

    public function test_an_administratively_closed_attempt_does_not_claim_the_timer_ended(): void
    {
        $exam = Exam::findOrFail(1);
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1');
        app(ExamAttempts::class)->setAvailability($student, $exam, false);
        $this->travel($exam->duration_mins + 5)->minutes();

        $this->followingRedirects()->post('/exams/submit/1', ['answers' => [1 => 2]])
            ->assertOk()->assertSee(__('web.examRefusedClosed'))->assertDontSee(__('web.examRefusedExpired'));
    }

    public function test_the_submit_button_opens_a_confirmation(): void
    {
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1');

        $this->actingAs($student)->get('/exams/questions/1')
            ->assertOk()
            ->assertSee('data-exam-submit', false)
            ->assertSee('id="exam-submit-dialog"', false)
            ->assertSee(__('web.examSubmitUnanswered'), false)
            ->assertSee('js/exam-submit.js', false);
    }

    public function test_the_exit_confirmation_says_the_attempt_is_used_up(): void
    {
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1');

        $this->actingAs($student)->get('/exams/questions/1')
            ->assertOk()
            ->assertSee(__('web.examExitConfirm'), false);
    }
}
