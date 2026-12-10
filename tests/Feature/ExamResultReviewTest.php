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
 * The graded attempt keeps its own review.
 *
 * It used to live in the session, so the page lost the per-question review on
 * the next visit and fell back to a score and a time, and the score itself went
 * with it once the session was gone. The review is written at grading time now,
 * which makes the result page the same on every visit.
 */
class ExamResultReviewTest extends TestCase
{
    use RefreshDatabase, Support;

    private $exam;

    private $questionOne;

    private $questionTwo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance('env', 'local');
        $this->seed(LocalDemoSeeder::class);
        $this->app->instance('env', 'testing');

        $this->exam = Exam::create([
            'skill_id' => Skill::first()->id,
            'name' => json_encode(['en' => 'Review test', 'ar' => 'اختبار']),
            'desc' => json_encode(['en' => 'd', 'ar' => 'د']),
            'img' => 'skills-hub-local-sample.svg',
            'question_no' => 2,
            'difficulty' => 1,
            'duration_mins' => 10,
            'attempts_allowed' => 1,
            'active' => true,
        ]);

        $this->questionOne = Question::create([
            'exam_id' => $this->exam->id, 'title' => 'First question',
            'option_1' => 'ONE-RIGHT', 'option_2' => 'ONE-WRONG',
            'option_3' => 'ONE-THIRD', 'option_4' => 'ONE-FOURTH',
            'right_ans' => 1,
        ]);
        $this->questionTwo = Question::create([
            'exam_id' => $this->exam->id, 'title' => 'Second question',
            'option_1' => 'TWO-FIRST', 'option_2' => 'TWO-RIGHT',
            'option_3' => 'TWO-THIRD', 'option_4' => 'TWO-FOURTH',
            'right_ans' => 2,
        ]);
    }

    /** one of two answered, and answered right: 50% */
    private function submitHalf($student)
    {
        $this->actingAs($student)->post('/exams/start/'.$this->exam->id)->assertRedirect();

        return $this->actingAs($student)
            ->post('/exams/submit/'.$this->exam->id, ['answers' => [$this->questionOne->id => 1]]);
    }

    public function test_the_review_is_written_with_the_attempt_at_grading_time(): void
    {
        $student = $this->makeUser('student');
        $this->submitHalf($student);

        $row = DB::table('exam_user')->where('user_id', $student->id)->where('exam_id', $this->exam->id)->first();
        $document = json_decode($row->review, true);

        $this->assertIsArray($document);
        $this->assertSame(2, $document['total']);
        $this->assertSame(1, $document['correct']);
        $this->assertSame(1, $document['unanswered']);
        $this->assertCount(2, $document['items']);
        $this->assertSame('ONE-RIGHT', $document['items'][0]['answer']);
        $this->assertTrue($document['items'][0]['correct']);
    }

    public function test_the_review_survives_a_new_session(): void
    {
        $student = $this->makeUser('student');
        $this->submitHalf($student);

        // a browser that comes back later has no session left at all
        $this->flushSession();

        $response = $this->actingAs($student)->get('/exams/result/'.$this->exam->id);
        $response->assertOk();
        $response->assertSee('<div class="review-block">', false);
        $response->assertSee('First question');
        $response->assertSee('Second question');
        $response->assertSee('ONE-RIGHT');
        $response->assertSee(__('web.answerCorrect'));
        $response->assertSee(__('web.notAnswered'));
        $response->assertSee('50%');
    }

    public function test_nothing_is_kept_in_the_session(): void
    {
        $student = $this->makeUser('student');
        $this->submitHalf($student);

        $this->assertNull(session('exam_summary.'.$student->id.'.'.$this->exam->id));
    }

    public function test_the_page_shows_the_score_as_a_fraction_and_a_percentage(): void
    {
        $student = $this->makeUser('student');
        $this->submitHalf($student);

        $response = $this->actingAs($student)->get('/exams/result/'.$this->exam->id);
        $response->assertOk();
        // the percentage the score column keeps
        $response->assertSee('50%');
        // and the fraction it was worked out from
        $response->assertSee('1 / 2');
        $response->assertSee(__('web.correct'));
    }

    public function test_the_verdict_follows_the_exams_own_passing_mark(): void
    {
        $student = $this->makeUser('student');
        $this->submitHalf($student);

        // 50% against the default mark of 60 fails
        $this->actingAs($student)->get('/exams/result/'.$this->exam->id)
            ->assertOk()
            ->assertSee('<div class="result-verdict result-verdict-failed">', false)
            ->assertSee(__('web.resultFailed'))
            ->assertSee(__('web.passingScore'));

        // the same attempt passes an exam whose mark is 40
        $this->exam->update(['passing_score' => 40]);
        $this->actingAs($student)->get('/exams/result/'.$this->exam->id)
            ->assertOk()
            ->assertSee('<div class="result-verdict result-verdict-passed">', false)
            ->assertSee(__('web.resultPassed'))
            ->assertDontSee('<div class="result-verdict result-verdict-failed">', false);
    }

    public function test_the_clock_and_the_attempt_number_come_from_the_attempt(): void
    {
        $this->exam->update(['attempts_allowed' => 2]);
        $student = $this->makeUser('student');

        $this->actingAs($student)->post('/exams/start/'.$this->exam->id)->assertRedirect();
        $this->travel(3)->minutes();
        $this->actingAs($student)->post('/exams/submit/'.$this->exam->id, ['answers' => [$this->questionOne->id => 1]]);

        $this->actingAs($student)->get('/exams/result/'.$this->exam->id)
            ->assertOk()
            // three minutes of the ten the exam allows, and the first of two attempts,
            // each said as a sentence rather than a fraction under a label
            ->assertSee(__('web.timeValue', ['used' => 3, 'allowed' => 10]))
            ->assertSee(__('web.attemptValue', ['used' => 1, 'allowed' => 2]))
            // no fraction under a label: the clock card is the sentence above
            ->assertDontSee('3 / 10');
    }

    public function test_a_stored_review_that_cannot_be_read_does_not_break_the_page(): void
    {
        $student = $this->makeUser('student');
        $this->submitHalf($student);

        $broken = [
            'nonsense',
            '{"items":[]}',
            '{"items":[{"title":1,"chosen":null,"correct":true}]}',
            '{"items":[{"title":"t","chosen":5,"correct":true,"answer":"a"}]}',
        ];

        foreach ($broken as $value) {
            DB::table('exam_user')->where('user_id', $student->id)->update(['review' => $value]);

            $this->actingAs($student)->get('/exams/result/'.$this->exam->id)
                ->assertOk()
                ->assertSee('50%')
                ->assertDontSee('<div class="review-block">', false);
        }
    }

    public function test_the_profile_row_shows_the_verdict(): void
    {
        $student = $this->makeUser('student');
        $this->submitHalf($student);

        $this->actingAs($student)->get('/profile')
            ->assertOk()
            ->assertSee(__('web.verdict'))
            ->assertSee('<span class="verdict verdict-failed">', false);

        $this->exam->update(['passing_score' => 40]);

        // a fresh user instance, so the profile reads the exams again instead of
        // the relation the first visit left loaded
        $this->actingAs($student->fresh())->get('/profile')
            ->assertOk()
            ->assertSee('<span class="verdict verdict-passed">', false);
    }
}
