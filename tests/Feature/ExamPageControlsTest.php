<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\Question;
use App\Models\Skill;
use Database\Seeders\LocalDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The two controls on the questions page: the clock and the way out of it.
 *
 * The timer drew an HOURS ring for every exam, so a ten minute exam opened on a
 * circle reading 0 HOURS. The submit button was type="button", so only the
 * script could send the form and a browser with JavaScript off could not submit
 * the exam at all, and its confirmation was an inline box while leaving the exam
 * used a proper dialog.
 */
class ExamPageControlsTest extends TestCase
{
    use RefreshDatabase, Support;

    private function exam(int $minutes): Exam
    {
        $this->app->instance('env', 'local');
        $this->seed(LocalDemoSeeder::class);
        $this->app->instance('env', 'testing');

        $exam = Exam::create([
            'skill_id' => Skill::first()->id,
            'name' => json_encode(['en' => 'Controls', 'ar' => 'اختبار']),
            'desc' => json_encode(['en' => 'd', 'ar' => 'د']),
            'img' => 'skills-hub-local-sample.svg',
            'question_no' => 1,
            'difficulty' => 1,
            'duration_mins' => $minutes,
            'attempts_allowed' => 1,
            'active' => true,
        ]);

        Question::create([
            'exam_id' => $exam->id, 'title' => 'Only question',
            'option_1' => 'A', 'option_2' => 'B', 'option_3' => 'C', 'option_4' => 'D',
            'right_ans' => 1,
        ]);

        return $exam;
    }

    public function test_a_ten_minute_exam_draws_no_hour_ring(): void
    {
        $exam = $this->exam(10);
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/'.$exam->id);

        $this->actingAs($student)->get('/exams/questions/'.$exam->id)
            ->assertOk()
            ->assertSee('data-hours="0"', false);
    }

    public function test_an_exam_of_an_hour_or_more_keeps_its_hour_ring(): void
    {
        $exam = $this->exam(90);
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/'.$exam->id);

        $this->actingAs($student)->get('/exams/questions/'.$exam->id)
            ->assertOk()
            ->assertSee('data-hours="1"', false);
    }

    public function test_the_submit_button_sends_the_form_without_a_script(): void
    {
        $exam = $this->exam(10);
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/'.$exam->id);

        $page = $this->actingAs($student)->get('/exams/questions/'.$exam->id)->assertOk();

        $page->assertSee('type="submit" form="exam-submit-form"', false);

        // the control that sends the exam is a submit button and not a scripted
        // button. The page as a whole now carries a type="button" of its own, the
        // menu toggle in the header, so this is asked of the exam's control rather
        // than of every button on the page.
        $this->assertStringNotContainsString('type="button" form="exam-submit-form"', $page->getContent());
    }

    public function test_both_confirmations_on_the_page_are_dialogs(): void
    {
        $exam = $this->exam(10);
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/'.$exam->id);

        $page = $this->actingAs($student)->get('/exams/questions/'.$exam->id)->assertOk();

        $page->assertSee('<dialog id="exam-submit-dialog"', false);
        $page->assertSee('<dialog id="exam-exit-dialog"', false);
        $page->assertDontSee('exam-submit-modal', false);
    }
}
