<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\Question;
use App\Models\Skill;
use Database\Seeders\LocalDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * A session outlives the code that wrote it.
 *
 * The result page reads the review the session kept at submit time, item by
 * item. The shape of that review changed when the page stopped carrying the
 * answer key: it used to be the title, an option list, the chosen number and
 * the right number, and it is now the title, the text of the chosen option and
 * a verdict. A summary written by the older code survives a deploy, its
 * review_id still matches the attempt, and the page then read a key that was
 * never there: an exam result answered with "Undefined array key" instead of
 * the page. These tests hold every shape the page can be handed.
 */
class ExamResultSessionShapeTest extends TestCase
{
    use RefreshDatabase, Support;

    private $exam;

    private $question;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance('env', 'local');
        $this->seed(LocalDemoSeeder::class);
        $this->app->instance('env', 'testing');

        $this->exam = Exam::create([
            'skill_id' => Skill::first()->id,
            'name' => json_encode(['en' => 'Session shape', 'ar' => 'اختبار']),
            'desc' => json_encode(['en' => 'd', 'ar' => 'د']),
            'img' => 'skills-hub-local-sample.svg',
            'question_no' => 1,
            'difficulty' => 1,
            'duration_mins' => 10,
            'active' => true,
        ]);

        $this->question = Question::create([
            'exam_id' => $this->exam->id, 'title' => 'Which one is right?',
            'option_1' => 'FIRST-OPTION', 'option_2' => 'SECOND-OPTION',
            'option_3' => 'THIRD-OPTION', 'option_4' => 'FOURTH-OPTION',
            'right_ans' => 1,
        ]);
    }

    private function submittedAttempt(): array
    {
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/'.$this->exam->id)->assertRedirect();
        $this->actingAs($student)->post('/exams/submit/'.$this->exam->id, [
            'answers' => [$this->question->id => 2],
        ])->assertRedirect('/exams/result/'.$this->exam->id);

        $row = DB::table('exam_user')->where('user_id', $student->id)->where('exam_id', $this->exam->id)->first();

        return [$student, $row];
    }

    private function summaryKey($student): string
    {
        return 'exam_summary.'.$student->id.'.'.$this->exam->id;
    }

    public function test_a_summary_kept_in_the_older_review_shape_still_renders(): void
    {
        [$student, $row] = $this->submittedAttempt();

        // exactly what the earlier code put in the session: no verdict key, an
        // option list instead, and the chosen answer as a number
        $summary = [
            'state' => 'submitted', 'score' => 0.0, 'time_mins' => 1,
            'review_id' => $row->review_id,
            'review' => [[
                'title' => 'Which one is right?',
                'options' => [1 => 'FIRST-OPTION', 2 => 'SECOND-OPTION', 3 => 'THIRD-OPTION', 4 => 'FOURTH-OPTION'],
                'chosen' => 2,
                'right' => 1,
            ]],
        ];

        $response = $this->withSession([$this->summaryKey($student) => $summary])
            ->actingAs($student)->get('/exams/result/'.$this->exam->id);

        $response->assertOk();
        $response->assertSee('0%');
        // the review is dropped whole rather than shown half-read
        $response->assertDontSee('<div class="review-block">', false);
        $response->assertDontSee(__('web.reviewTitle'));
    }

    public function test_a_summary_missing_only_the_verdict_still_renders(): void
    {
        [$student, $row] = $this->submittedAttempt();

        $summary = [
            'review_id' => $row->review_id,
            'review' => [['title' => 'Which one is right?', 'chosen' => 'SECOND-OPTION']],
        ];

        $this->withSession([$this->summaryKey($student) => $summary])
            ->actingAs($student)->get('/exams/result/'.$this->exam->id)
            ->assertOk()
            ->assertDontSee('<div class="review-block">', false);
    }

    public function test_a_summary_that_is_not_an_array_does_not_break_the_page(): void
    {
        [$student, $row] = $this->submittedAttempt();

        foreach (['a string', 42, ['review_id' => $row->review_id, 'review' => 'nonsense']] as $summary) {
            $this->withSession([$this->summaryKey($student) => $summary])
                ->actingAs($student)->get('/exams/result/'.$this->exam->id)
                ->assertOk()
                ->assertDontSee('<div class="review-block">', false);
        }
    }

    public function test_the_review_written_now_is_still_shown(): void
    {
        [$student] = $this->submittedAttempt();

        $this->actingAs($student)->get('/exams/result/'.$this->exam->id)
            ->assertOk()
            ->assertSee('<div class="review-block">', false)
            ->assertSee('SECOND-OPTION')
            ->assertDontSee('FIRST-OPTION')
            ->assertSee(__('web.answerWrong'));
    }

    public function test_a_result_with_no_kept_answers_still_renders(): void
    {
        [$student] = $this->submittedAttempt();

        $this->flushSession();
        $this->actingAs($student)->get('/exams/result/'.$this->exam->id)
            ->assertOk()
            ->assertSee('0%')
            ->assertDontSee('<div class="review-block">', false);
    }

    public function test_a_summary_from_a_different_attempt_is_ignored(): void
    {
        [$student] = $this->submittedAttempt();

        $summary = [
            'review_id' => 'a-different-attempt',
            'review' => [['title' => 'Which one is right?', 'chosen' => 'FIRST-OPTION', 'correct' => true]],
        ];

        $this->withSession([$this->summaryKey($student) => $summary])
            ->actingAs($student)->get('/exams/result/'.$this->exam->id)
            ->assertOk()
            ->assertDontSee('<div class="review-block">', false)
            ->assertDontSee('FIRST-OPTION');
    }
}
