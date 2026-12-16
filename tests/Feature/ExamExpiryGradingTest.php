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
 * What happens when the clock runs out.
 *
 * The answers are kept as they are picked, so an attempt that ends on the clock
 * is graded from them instead of being closed with nothing. Before this, the
 * page said the time had run out and offered another attempt, while the attempt
 * kept no score: the result page turned the student away and the profile kept a
 * row with no result behind it, for good.
 */
class ExamExpiryGradingTest extends TestCase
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
            'name' => json_encode(['en' => 'Expiry test', 'ar' => 'اختبار']),
            'desc' => json_encode(['en' => 'd', 'ar' => 'د']),
            'img' => 'skills-hub-local-sample.svg',
            'question_no' => 2,
            'difficulty' => 1,
            'duration_mins' => 10,
            'attempts_allowed' => 2,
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

    /** one of the two answered, and answered right, then the clock runs out */
    private function runOutOfTime($student): void
    {
        $this->actingAs($student)->post('/exams/start/'.$this->exam->id)->assertRedirect();
        $this->actingAs($student)->postJson('/exams/answer/'.$this->exam->id, [
            'question_id' => $this->questionOne->id,
            'choice' => 1,
        ])->assertOk();

        $this->travel(11)->minutes();
    }

    public function test_an_attempt_that_runs_out_of_time_is_graded_from_the_saved_answers(): void
    {
        $student = $this->makeUser('student');
        $this->runOutOfTime($student);

        // opening the exam page settles the attempt
        $this->actingAs($student)->get('/exams/show/'.$this->exam->id)
            ->assertOk()
            ->assertSee(__('web.examTimeEnded'));

        $row = DB::table('exam_user')->where('user_id', $student->id)->first();
        $this->assertSame('closed', $row->status);
        $this->assertSame(50.0, (float) $row->score, 'one right of two is half');
        $this->assertTrue((bool) $row->time_up, 'the attempt says why it ended');
        $this->assertSame(600, (int) $row->time_secs, 'the clock was the exam length');
        $this->assertNotNull($row->review, 'the graded answers are kept');
        $this->assertDatabaseCount('exam_answers', 0);
    }

    public function test_the_expired_attempt_has_a_result_page_that_says_the_time_ran_out(): void
    {
        $student = $this->makeUser('student');
        $this->runOutOfTime($student);
        $this->actingAs($student)->get('/exams/show/'.$this->exam->id);

        $this->actingAs($student)->get('/exams/result/'.$this->exam->id)
            ->assertOk()
            ->assertSee(__('web.resultTimeUp'))
            ->assertSee('50%')
            ->assertSee('ONE-RIGHT');
    }

    public function test_the_profile_keeps_a_row_with_a_way_into_its_result(): void
    {
        $student = $this->makeUser('student');
        $this->runOutOfTime($student);
        $this->actingAs($student)->get('/exams/show/'.$this->exam->id);

        $this->actingAs($student->fresh())->get('/profile')
            ->assertOk()
            ->assertSee('50%')
            ->assertSee(url('exams/result/'.$this->exam->id), false);
    }

    public function test_a_form_that_arrives_after_the_clock_sends_the_student_to_the_result(): void
    {
        $student = $this->makeUser('student');
        $this->runOutOfTime($student);

        $this->actingAs($student)
            ->post('/exams/submit/'.$this->exam->id, ['answers' => [
                $this->questionOne->id => 1,
                $this->questionTwo->id => 2,
            ]])
            ->assertRedirect(url('exams/result/'.$this->exam->id));

        // the saved answers were graded, not the late form
        $row = DB::table('exam_user')->where('user_id', $student->id)->first();
        $this->assertSame(50.0, (float) $row->score);
        $this->assertTrue((bool) $row->time_up);
    }

    public function test_the_next_attempt_is_not_marked_as_one_that_ran_out(): void
    {
        $student = $this->makeUser('student');
        $this->runOutOfTime($student);
        $this->actingAs($student)->get('/exams/show/'.$this->exam->id);

        $this->actingAs($student)->post('/exams/start/'.$this->exam->id)->assertRedirect();

        $row = DB::table('exam_user')->where('user_id', $student->id)->first();
        $this->assertSame('opened', $row->status);
        $this->assertFalse((bool) $row->time_up);
        $this->assertNull($row->score);
    }
}
