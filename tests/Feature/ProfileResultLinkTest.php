<?php

namespace Tests\Feature;

use App\Models\Exam;
use Database\Seeders\LocalDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The profile table listed finished attempts with no way into them: the result
 * page was only reachable through the redirect straight after submitting.
 */
class ProfileResultLinkTest extends TestCase
{
    use RefreshDatabase, Support;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance('env', 'local');
        $this->seed(LocalDemoSeeder::class);
        $this->app->instance('env', 'testing');
    }

    private function submitExamOne($student)
    {
        $this->actingAs($student)->post('/exams/start/1')->assertRedirect('/exams/questions/1');

        return $this->actingAs($student)
            ->post('/exams/submit/1', ['answers' => [1 => 2, 2 => 3, 3 => 1]]);
    }

    public function test_a_finished_attempt_links_to_its_own_result()
    {
        $student = $this->makeUser('student');
        $this->submitExamOne($student)->assertRedirect('/exams/result/1');

        $this->actingAs($student)->get('/profile')
            ->assertOk()
            ->assertSee('href="' . url('exams/result/1') . '"', false);

        // and the link lands on a page the student can read
        $this->actingAs($student)->get('/exams/result/1')
            ->assertOk()
            ->assertSee(__('web.resultTitle'))
            ->assertSee('100%');
    }

    public function test_an_attempt_that_is_not_finished_gets_no_link()
    {
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1')->assertRedirect('/exams/questions/1');

        $this->actingAs($student)->get('/profile')
            ->assertOk()
            ->assertDontSee('href="' . url('exams/result/1') . '"', false);
    }

    public function test_an_expired_attempt_is_graded_and_links_to_its_result()
    {
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1')->assertRedirect('/exams/questions/1');
        $this->travel(Exam::findOrFail(1)->duration_mins + 1)->minutes();
        $this->actingAs($student)->post('/exams/submit/1', ['answers' => [1 => 2]])
            ->assertRedirect('/exams/result/1');

        $this->actingAs($student)->get('/profile')
            ->assertOk()
            ->assertSee('href="' . url('exams/result/1') . '"', false);
    }

    public function test_a_closed_attempt_with_no_score_gets_no_link()
    {
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1')->assertRedirect('/exams/questions/1');

        // a row from before expiry graded anything: closed, and no score to show
        DB::table('exam_user')->where('user_id', $student->id)
            ->update(['status' => 'closed', 'score' => null]);

        $this->actingAs($student)->get('/profile')
            ->assertOk()
            ->assertDontSee('href="' . url('exams/result/1') . '"', false);
    }

    public function test_the_link_never_opens_another_students_attempt()
    {
        $owner = $this->makeUser('student');
        $this->submitExamOne($owner);

        $other = $this->makeUser('student');
        $this->actingAs($other)->get('/exams/result/1')
            ->assertRedirect(url('exams/show/1'));

        $this->actingAs($other)->get('/profile')
            ->assertOk()
            ->assertDontSee('href="' . url('exams/result/1') . '"', false);
    }

    public function test_the_action_column_speaks_the_page_language()
    {
        $student = $this->makeUser('student');
        $this->submitExamOne($student);
        $this->from('/')->get('/lang/set/ar')->assertRedirect();

        $this->actingAs($student)->get('/profile')
            ->assertOk()
            ->assertSee(__('web.resultLink', [], 'ar'));
    }

    public function test_a_wrong_role_gets_the_404_rather_than_a_result_page()
    {
        $this->actingAs($this->makeUser('admin'))->get('/exams/result/1')->assertNotFound();
    }
}
