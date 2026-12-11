<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\Question;
use App\Models\Skill;
use Database\Seeders\LocalDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * An exam can be reopened, so the result page carries the answer key only when
 * no attempt is left.
 *
 * The key is dropped on the server before the page is built, so the markup of a
 * student who still has an attempt in hand never contains it. What the page
 * always keeps is the question, the option the student picked and whether it was
 * right.
 */
class ExamResultAnswerKeyTest extends TestCase
{
    use RefreshDatabase, Support;

    private const OPTIONS = [
        1 => [0 => 'RIGHT-ONE', 1 => 'WRONG-TWO', 2 => 'WRONG-THREE', 3 => 'WRONG-FOUR'],
        2 => [0 => 'WRONG-A', 1 => 'WRONG-B', 2 => 'RIGHT-C', 3 => 'WRONG-D'],
    ];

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
            'name' => json_encode(['en' => 'Answer key test', 'ar' => 'اختبار']),
            'desc' => json_encode(['en' => 'd', 'ar' => 'د']),
            'img' => 'skills-hub-local-sample.svg',
            'question_no' => 2,
            'difficulty' => 1,
            'duration_mins' => 10,
            'attempts_allowed' => 1,
            'active' => true,
        ]);

        $this->questionOne = Question::create([
            'exam_id' => $this->exam->id, 'title' => 'Question one',
            'option_1' => self::OPTIONS[1][0], 'option_2' => self::OPTIONS[1][1],
            'option_3' => self::OPTIONS[1][2], 'option_4' => self::OPTIONS[1][3],
            'right_ans' => 1,
        ]);
        $this->questionTwo = Question::create([
            'exam_id' => $this->exam->id, 'title' => 'Question two',
            'option_1' => self::OPTIONS[2][0], 'option_2' => self::OPTIONS[2][1],
            'option_3' => self::OPTIONS[2][2], 'option_4' => self::OPTIONS[2][3],
            'right_ans' => 3,
        ]);
    }

    /** question one answered wrongly, question two left alone */
    private function submitWrongFirstOnly($student)
    {
        $this->actingAs($student)->post('/exams/start/'.$this->exam->id)->assertRedirect();

        return $this->actingAs($student)
            ->post('/exams/submit/'.$this->exam->id, ['answers' => [$this->questionOne->id => 2]]);
    }

    public function test_the_key_stays_off_the_page_while_an_attempt_remains(): void
    {
        $this->exam->update(['attempts_allowed' => 2]);
        $student = $this->makeUser('student');
        $this->submitWrongFirstOnly($student)->assertRedirect('/exams/result/'.$this->exam->id);

        $response = $this->actingAs($student)->get('/exams/result/'.$this->exam->id);
        $response->assertOk();

        // what the student picked is on the page
        $response->assertSee('WRONG-TWO');
        // no right option, and no other option of either question
        foreach (['RIGHT-ONE', 'RIGHT-C', 'WRONG-THREE', 'WRONG-FOUR', 'WRONG-A', 'WRONG-B', 'WRONG-D'] as $hidden) {
            $response->assertDontSee($hidden);
        }

        // the verdicts are there
        $response->assertSee('<span class="review-verdict review-verdict-wrong">', false);
        $response->assertSee('<span class="review-verdict review-verdict-skipped">', false);
        $response->assertDontSee('<span class="review-verdict review-verdict-right">', false);
        // and the page says when the key appears
        $response->assertSee(__('web.keyAfterLastAttempt'));
    }

    public function test_the_key_shows_once_no_attempt_is_left(): void
    {
        $student = $this->makeUser('student');
        $this->submitWrongFirstOnly($student)->assertRedirect('/exams/result/'.$this->exam->id);

        $response = $this->actingAs($student)->get('/exams/result/'.$this->exam->id);
        $response->assertOk();

        // the one attempt this exam allows is spent, so both right options show
        $response->assertSee('RIGHT-ONE');
        $response->assertSee('RIGHT-C');
        $response->assertSee(__('web.correctAnswer'));
        // the options the student did not pick stay off the page
        $response->assertDontSee('WRONG-THREE');
        $response->assertDontSee('WRONG-A');
        $response->assertDontSee(__('web.keyAfterLastAttempt'));
    }

    public function test_a_final_attempt_answered_right_marks_every_answer_correct(): void
    {
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/'.$this->exam->id)->assertRedirect();
        $this->actingAs($student)->post('/exams/submit/'.$this->exam->id, [
            'answers' => [$this->questionOne->id => 1, $this->questionTwo->id => 3],
        ])->assertRedirect('/exams/result/'.$this->exam->id);

        $response = $this->actingAs($student)->get('/exams/result/'.$this->exam->id);
        $response->assertOk();
        $response->assertSee(__('web.answerCorrect'));
        $response->assertSee('RIGHT-ONE');
        $response->assertSee('RIGHT-C');
        $response->assertSee('100%');
    }

    public function test_an_admin_reopen_hides_the_key_again(): void
    {
        $student = $this->makeUser('student');
        $this->submitWrongFirstOnly($student);

        // the last attempt is spent, so the key is on the page
        $this->actingAs($student)->get('/exams/result/'.$this->exam->id)->assertOk()->assertSee('RIGHT-ONE');

        $admin = $this->makeUser('admin');
        $this->actingAs($admin)
            ->post('/dashboard/students/open-exam/'.$student->id.'/'.$this->exam->id)
            ->assertRedirect();

        // the attempt is open again, so the result page has nothing to show and
        // sends the student back to the exam
        $this->actingAs($student)->get('/exams/result/'.$this->exam->id)
            ->assertRedirect('/exams/show/'.$this->exam->id);
        $this->assertDatabaseHas('exam_user', [
            'user_id' => $student->id, 'exam_id' => $this->exam->id, 'review' => null,
        ]);

        // the reopened attempt is a real one again: it starts, and when it is
        // submitted the key is back off the page, because that was the last one
        $this->actingAs($student)->post('/exams/start/'.$this->exam->id)->assertRedirect('/exams/questions/'.$this->exam->id);
        $this->actingAs($student)->post('/exams/submit/'.$this->exam->id, ['answers' => [$this->questionOne->id => 2]]);
        $this->actingAs($student)->get('/exams/result/'.$this->exam->id)
            ->assertOk()
            ->assertSee('WRONG-TWO')
            ->assertSee('RIGHT-ONE');
    }

    public function test_the_verdicts_speak_the_page_language(): void
    {
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/'.$this->exam->id)->assertRedirect();
        $this->from('/')->get('/lang/set/ar')->assertRedirect();
        $this->actingAs($student)->post('/exams/submit/'.$this->exam->id, ['answers' => [$this->questionOne->id => 2]]);

        $this->actingAs($student)->get('/exams/result/'.$this->exam->id)
            ->assertOk()
            ->assertSee(__('web.answerWrong', [], 'ar'))
            ->assertSee(__('web.correctAnswer', [], 'ar'))
            ->assertSee(__('web.resultFailed', [], 'ar'));
    }
}
