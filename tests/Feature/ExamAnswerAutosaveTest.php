<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\Question;
use Database\Seeders\LocalDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Answers kept while the exam is running.
 *
 * An answer used to live only in the browser until the form was submitted, so a
 * closed tab or a dropped connection lost the whole attempt. Each pick is now
 * sent to the server, and the questions page draws the kept answers back.
 */
class ExamAnswerAutosaveTest extends TestCase
{
    use RefreshDatabase, Support;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance('env', 'local');
        $this->seed(LocalDemoSeeder::class);
        $this->app->instance('env', 'testing');
    }

    public function test_an_answer_is_kept_as_soon_as_it_is_picked(): void
    {
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1');

        $this->actingAs($student)->postJson('/exams/answer/1', ['question_id' => 1, 'choice' => 3])
            ->assertOk()->assertJsonPath('ok', true)->assertJsonPath('saved', 1);
        $this->assertDatabaseHas('exam_answers', ['question_id' => 1, 'choice' => 3]);

        // a later pick replaces the first one instead of adding a second row
        $this->actingAs($student)->postJson('/exams/answer/1', ['question_id' => 1, 'choice' => 4])->assertOk();
        $this->assertDatabaseCount('exam_answers', 1);
        $this->assertDatabaseHas('exam_answers', ['question_id' => 1, 'choice' => 4]);
    }

    public function test_the_kept_answers_are_drawn_back_on_the_questions_page(): void
    {
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1');
        $this->actingAs($student)->postJson('/exams/answer/1', ['question_id' => 1, 'choice' => 3]);
        $this->actingAs($student)->postJson('/exams/answer/1', ['question_id' => 2, 'choice' => 2]);

        $page = $this->actingAs($student)->get('/exams/questions/1')->assertOk();

        $this->assertSame(['1' => '3', '2' => '2'], $this->checkedRadios($page->getContent()));
    }

    public function test_a_question_from_another_exam_cannot_be_saved(): void
    {
        $skill = Exam::findOrFail(1)->skill;
        $other = Exam::create([
            'skill_id' => $skill->id,
            'name' => json_encode(['en' => 'Another exam', 'ar' => 'اختبار آخر']),
            'desc' => json_encode(['en' => 'Another exam', 'ar' => 'اختبار آخر']),
            'img' => 'skills-hub-local-sample.svg',
            'question_no' => 1,
            'difficulty' => 1,
            'duration_mins' => 5,
            'active' => true,
        ]);
        $question = Question::create([
            'exam_id' => $other->id,
            'title' => 'A question of the other exam',
            'option_1' => 'a', 'option_2' => 'b', 'option_3' => 'c', 'option_4' => 'd',
            'right_ans' => 1,
        ]);

        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1');

        $this->actingAs($student)->postJson('/exams/answer/1', ['question_id' => $question->id, 'choice' => 1])
            ->assertNotFound();
        $this->assertDatabaseCount('exam_answers', 0);
    }

    public function test_an_answer_is_refused_once_the_attempt_is_over(): void
    {
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1');
        $this->actingAs($student)->post('/exams/submit/1', ['answers' => [1 => 2]]);

        $this->actingAs($student)->postJson('/exams/answer/1', ['question_id' => 1, 'choice' => 3])
            ->assertStatus(409)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('message', __('web.examAttemptClosed'));
        $this->assertDatabaseCount('exam_answers', 0);
    }

    public function test_the_kept_answers_go_when_the_attempt_is_graded_or_reopened(): void
    {
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1');
        $this->actingAs($student)->postJson('/exams/answer/1', ['question_id' => 1, 'choice' => 3]);
        $this->assertDatabaseCount('exam_answers', 1);

        // graded: the score holds the answers now
        $this->actingAs($student)->post('/exams/submit/1', ['answers' => [1 => 3]]);
        $this->assertDatabaseCount('exam_answers', 0);

        // reopened by the admin, answered again, reopened again
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->post('/dashboard/students/open-exam/'.$student->id.'/1');
        $this->actingAs($student)->post('/exams/start/1')->assertRedirect('/exams/questions/1');
        $this->actingAs($student)->postJson('/exams/answer/1', ['question_id' => 1, 'choice' => 2])->assertOk();
        $this->assertDatabaseCount('exam_answers', 1);

        $this->actingAs($admin)->post('/dashboard/students/open-exam/'.$student->id.'/1');
        $this->assertDatabaseCount('exam_answers', 0);
    }

    public function test_keeping_an_answer_needs_a_student_with_an_open_attempt(): void
    {
        // no session at all
        $this->postJson('/exams/answer/1', ['question_id' => 1, 'choice' => 1])->assertUnauthorized();
        // wrong role
        $this->actingAs($this->makeUser('admin'))->postJson('/exams/answer/1', ['question_id' => 1, 'choice' => 1])
            ->assertNotFound();
        // a student who has not started the exam
        $this->actingAs($this->makeUser('student'))->postJson('/exams/answer/1', ['question_id' => 1, 'choice' => 1])
            ->assertStatus(409);
    }

    public function test_the_choice_has_to_be_one_of_the_four_options(): void
    {
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1');

        $this->actingAs($student)->postJson('/exams/answer/1', ['question_id' => 1, 'choice' => 5])
            ->assertStatus(422);
        $this->actingAs($student)->postJson('/exams/answer/1', ['choice' => 1])->assertStatus(422);
        $this->assertDatabaseCount('exam_answers', 0);
    }

    /**
     * The radios that came back checked, keyed by question.
     */
    private function checkedRadios(string $html): array
    {
        $document = new \DOMDocument();
        libxml_use_internal_errors(true);
        $document->loadHTML($html);
        libxml_clear_errors();

        $checked = [];
        foreach ($document->getElementsByTagName('input') as $input) {
            if ($input->getAttribute('type') === 'radio' && $input->hasAttribute('checked')) {
                $checked[$input->getAttribute('data-exam-answer')] = $input->getAttribute('value');
            }
        }

        return $checked;
    }
}
