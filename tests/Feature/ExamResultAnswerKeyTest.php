<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\Question;
use App\Models\Skill;
use Database\Seeders\LocalDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * An exam can be reopened, so a result page that shows which option was correct
 * hands the answer key to anyone the student shows it to. The page keeps the
 * verdict per question and the option the student picked, and nothing else.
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

    public function test_a_wrong_answer_shows_the_chosen_option_and_never_the_correct_one()
    {
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/'.$this->exam->id)->assertRedirect();
        // question one answered wrongly, question two left alone
        $this->actingAs($student)->post('/exams/submit/'.$this->exam->id, ['answers' => [$this->questionOne->id => 2]])
            ->assertRedirect('/exams/result/'.$this->exam->id);

        $response = $this->actingAs($student)->get('/exams/result/'.$this->exam->id);
        $response->assertOk();

        // what the student picked is on the page
        $response->assertSee('WRONG-TWO');
        // neither correct option is
        $response->assertDontSee('RIGHT-ONE');
        $response->assertDontSee('RIGHT-C');
        // and no other option of either question either
        $response->assertDontSee('WRONG-THREE');
        $response->assertDontSee('WRONG-FOUR');
        $response->assertDontSee('WRONG-A');
        $response->assertDontSee('WRONG-B');
        $response->assertDontSee('WRONG-D');

        // the verdicts are there
        $response->assertSee(__('web.answerWrong'));
        $response->assertSee(__('web.notAnswered'));
        // one wrong verdict, one not-answered, and no correct verdict in the markup
        $response->assertSee('<span class="review-verdict review-verdict-wrong">', false);
        $response->assertSee('<span class="review-verdict review-verdict-skipped">', false);
        $response->assertDontSee('<span class="review-verdict review-verdict-right">', false);
    }

    public function test_a_correct_answer_is_marked_correct()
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

    public function test_the_page_still_opens_for_an_attempt_from_an_earlier_session()
    {
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/'.$this->exam->id)->assertRedirect();
        $this->actingAs($student)->post('/exams/submit/'.$this->exam->id, [
            'answers' => [$this->questionOne->id => 1, $this->questionTwo->id => 3],
        ]);

        // a later visit has no submit summary in the session; the score still shows
        $this->flushSession();
        $this->actingAs($student)->get('/exams/result/'.$this->exam->id)
            ->assertOk()
            ->assertSee('100%')
            ->assertDontSee('RIGHT-C');
    }

    public function test_the_verdicts_speak_the_page_language()
    {
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/'.$this->exam->id)->assertRedirect();
        $this->from('/')->get('/lang/set/ar')->assertRedirect();
        $this->actingAs($student)->post('/exams/submit/'.$this->exam->id, ['answers' => [$this->questionOne->id => 2]]);

        $this->actingAs($student)->get('/exams/result/'.$this->exam->id)
            ->assertOk()
            ->assertSee(__('web.answerWrong', [], 'ar'))
            ->assertDontSee('RIGHT-ONE');
    }
}
