<?php

namespace Tests\Feature;

use App\Models\Exam;
use Database\Seeders\LocalDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * What the exam page says about the attempt, and what it offers.
 *
 * The page used to read the raw status of the row to decide the start button, so
 * an attempt that had run out of time still looked open: the page showed a
 * message saying the session had ended next to a start button, and pressing the
 * button only produced a second message refusing it. The page now settles the
 * state before it draws anything, and a control is only there when pressing it
 * leads somewhere.
 */
class ExamShowStateTest extends TestCase
{
    use RefreshDatabase, Support;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance('env', 'local');
        $this->seed(LocalDemoSeeder::class);
        $this->app->instance('env', 'testing');
    }

    public function test_an_expired_attempt_is_closed_on_read_and_offers_no_control(): void
    {
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1')->assertRedirect('/exams/questions/1');
        $this->travel(11)->minutes();

        $page = $this->actingAs($student)->get('/exams/show/1')->assertOk();

        // the first render is already the final answer: one message, no control
        $page->assertSee(__('web.examTimeEnded'));
        $page->assertDontSee(__('web.examRetryAvailable'));
        $page->assertDontSee(__('web.startExamBtn'));
        $page->assertDontSee(__('web.continueExamBtn'));
        $page->assertDontSee('exams/start/1', false);

        // reading the page settled the row instead of leaving it looking open,
        // and the answers saved on the way were graded
        $this->assertDatabaseHas('exam_user', [
            'exam_id' => 1, 'user_id' => $student->id, 'status' => 'closed', 'time_up' => true,
        ]);
        $this->assertNotNull(DB::table('exam_user')->where('user_id', $student->id)->first()->score);
    }

    public function test_a_running_attempt_offers_continue_and_says_the_clock_runs(): void
    {
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1');

        $page = $this->actingAs($student)->get('/exams/show/1')->assertOk();

        $page->assertSee(__('web.examStateOpen'));
        $page->assertSee(__('web.continueExamBtn'));
        $page->assertSee('exams/start/1', false);
        $page->assertDontSee(__('web.startExamBtn'));
    }

    public function test_a_submitted_attempt_with_nothing_left_shows_the_reopen_line_and_no_control(): void
    {
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1');
        $this->actingAs($student)->post('/exams/submit/1', ['answers' => [1 => 2]]);

        $page = $this->actingAs($student)->get('/exams/show/1')->assertOk();

        $page->assertSee(__('web.examAlreadySubmitted'));
        $page->assertSee(__('web.examAskAdminToReopen'));
        $page->assertDontSee(__('web.examRetryAvailable'));
        $page->assertDontSee('exams/start/1', false);
    }

    public function test_an_attempt_the_admin_closed_offers_no_control_even_with_attempts_left(): void
    {
        Exam::findOrFail(1)->update(['attempts_allowed' => 3]);
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1');

        $this->actingAs($this->makeUser('admin'))
            ->post('/dashboard/students/close-exam/'.$student->id.'/1');

        $page = $this->actingAs($student)->get('/exams/show/1')->assertOk();

        $page->assertSee(__('web.examAttemptClosed'));
        $page->assertDontSee(__('web.examRetryAvailable'));
        $page->assertDontSee('exams/start/1', false);
    }

    public function test_an_exam_with_an_attempt_left_says_so_and_offers_the_button(): void
    {
        Exam::findOrFail(1)->update(['attempts_allowed' => 2]);
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1');
        $this->actingAs($student)->post('/exams/submit/1', ['answers' => [1 => 2]]);

        $page = $this->actingAs($student)->get('/exams/show/1')->assertOk();

        $page->assertSee(__('web.examAlreadySubmitted'));
        $page->assertSee(__('web.examRetryAvailable'));
        $page->assertDontSee(__('web.examAskAdminToReopen'));
        $page->assertSee('exams/start/1', false);
    }

    public function test_the_questions_page_sends_an_expired_attempt_to_a_page_without_a_control(): void
    {
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1');
        $this->travel(11)->minutes();

        $this->actingAs($student)->get('/exams/questions/1')->assertRedirect('/exams/show/1');

        $page = $this->actingAs($student)->get('/exams/show/1')->assertOk();
        $page->assertSee(__('web.examTimeEnded'));
        $page->assertDontSee('exams/start/1', false);
    }
}
