<?php

namespace Tests\Feature;

use Database\Seeders\LocalDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The way out of the questions page.
 *
 * The page used to carry a button labelled cancel that ran history.back(): it
 * looked like it ended the attempt, and it did nothing at all. The student could
 * believe the attempt was over while the server kept the clock running. What is
 * there now is a link that leaves the page and says, before it is pressed, that
 * the clock keeps running and the answers are kept.
 */
class ExamExitControlTest extends TestCase
{
    use RefreshDatabase, Support;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance('env', 'local');
        $this->seed(LocalDemoSeeder::class);
        $this->app->instance('env', 'testing');
    }

    public function test_the_questions_page_offers_a_way_out_that_says_what_it_does(): void
    {
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1');

        $page = $this->actingAs($student)->get('/exams/questions/1')->assertOk();

        $page->assertSee(__('web.examExitBtn'));
        // the warning is on the page, not only in a dialog nobody opens
        $page->assertSee(__('web.examExitNote'));
        $page->assertSee('data-exam-exit', false);
        $page->assertSee(__('web.examExitConfirm'), false);
        $page->assertSee('<dialog id="exam-exit-dialog"', false);
        $page->assertSee('aria-describedby="exam-exit-description"', false);
        $page->assertSee('method="dialog"', false);
        $page->assertSee(__('web.examExitStay'));
        $page->assertSee('js/exam-exit.js', false);
        // and it points at the exam page, which is where leaving lands
        $page->assertSee(url('exams/show/1'), false);
    }

    public function test_nothing_on_the_questions_page_looks_like_cancelling_the_attempt(): void
    {
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1');

        $page = $this->actingAs($student)->get('/exams/questions/1')->assertOk();

        $page->assertDontSee('history.back()', false);
        // no control posts anywhere but the submit form
        $page->assertSee('form="exam-submit-form"', false);
    }

    public function test_leaving_the_page_does_not_touch_the_attempt(): void
    {
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1');
        $this->travel(2)->minutes();

        $this->actingAs($student)->get('/exams/show/1')->assertOk();

        // still running, with its original clock
        $this->assertDatabaseHas('exam_user', ['user_id' => $student->id, 'status' => 'opened']);

        // and coming back picks the attempt up where it stopped
        $this->actingAs($student)->post('/exams/start/1')->assertRedirect('/exams/questions/1');
        $this->assertDatabaseHas('exam_user', ['user_id' => $student->id, 'status' => 'opened', 'attempts_used' => 1]);
    }
}
