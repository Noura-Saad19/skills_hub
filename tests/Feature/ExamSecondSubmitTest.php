<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\Question;
use Database\Seeders\LocalDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * A second submit for the same attempt.
 *
 * Two tabs, or two clicks on a slow connection: the attempt is locked and read
 * again inside the transaction, so the second one grades nothing and the stored
 * score does not change. What it used to do silently is land on the result page
 * with no word about why the answers it carried were ignored.
 */
class ExamSecondSubmitTest extends TestCase
{
    use RefreshDatabase, Support;

    public function test_the_second_submit_keeps_the_first_score_and_says_so(): void
    {
        $this->app->instance('env', 'local');
        $this->seed(LocalDemoSeeder::class);
        $this->app->instance('env', 'testing');

        $exam = Exam::firstOrFail();
        $questions = Question::where('exam_id', $exam->id)->orderBy('id')->get();
        $student = $this->makeUser('student');

        $this->actingAs($student)->post('/exams/start/'.$exam->id);

        $right = [];
        foreach ($questions as $question) {
            $right[$question->id] = $question->right_ans;
        }
        $this->actingAs($student)->post('/exams/submit/'.$exam->id, ['answers' => $right])
            ->assertRedirect('/exams/result/'.$exam->id);

        $first = (float) DB::table('exam_user')->where('user_id', $student->id)->first()->score;
        $this->assertSame(100.0, $first);

        $wrong = [];
        foreach ($questions as $question) {
            $wrong[$question->id] = ((int) $question->right_ans % 4) + 1;
        }

        $this->actingAs($student)->post('/exams/submit/'.$exam->id, ['answers' => $wrong])
            ->assertRedirect('/exams/result/'.$exam->id)
            ->assertSessionHas('exam_notice', __('web.examAlreadySubmitted'));

        $this->assertSame($first, (float) DB::table('exam_user')->where('user_id', $student->id)->first()->score,
            'the recorded score is still the one that was submitted first');

        $this->get('/exams/result/'.$exam->id)->assertOk()->assertSee(__('web.examAlreadySubmitted'));
    }

    public function test_a_stale_tab_that_posts_an_empty_form_is_told_what_happened(): void
    {
        $this->app->instance('env', 'local');
        $this->seed(LocalDemoSeeder::class);
        $this->app->instance('env', 'testing');

        $exam = Exam::firstOrFail();
        $student = $this->makeUser('student');
        $questions = Question::where('exam_id', $exam->id)->orderBy('id')->get();

        $this->actingAs($student)->post('/exams/start/'.$exam->id);

        $right = [];
        foreach ($questions as $question) {
            $right[$question->id] = $question->right_ans;
        }
        $this->actingAs($student)->post('/exams/submit/'.$exam->id, ['answers' => $right]);

        // the tab left open past the submit: nothing was chosen in it, so the form
        // fails the rules. The attempt is what cannot take an answer any more, and
        // the sentence says so instead of asking for a field the page no longer
        // offers.
        $this->actingAs($student)
            ->from('/exams/questions/'.$exam->id)
            ->post('/exams/submit/'.$exam->id, ['answers' => []])
            ->assertRedirect('/exams/result/'.$exam->id)
            ->assertSessionHas('exam_notice', __('web.examAlreadySubmitted'))
            ->assertSessionHasNoErrors();
    }
}
