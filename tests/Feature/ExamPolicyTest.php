<?php

namespace Tests\Feature;

use App\Models\Cat;
use App\Models\Exam;
use App\Models\Skill;
use Database\Seeders\LocalDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExamPolicyTest extends TestCase
{
    use RefreshDatabase, Support;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance('env', 'local');
        $this->seed(LocalDemoSeeder::class);
        $this->app->instance('env', 'testing');
    }

    public function test_completed_attempt_has_one_score_and_no_answer_key_in_the_api(): void
    {
        $student = $this->makeUser('student');
        Sanctum::actingAs($student);
        $this->getJson('/api/exams/show-questions/1')->assertStatus(409);
        $this->postJson('/api/exams/start/1')->assertOk()->assertJsonPath('state', 'open');
        $this->getJson('/api/exams/show-questions/1')->assertOk()
            ->assertJsonPath('data.questions.0.option_2', '$')->assertDontSee('right_ans');
        $this->postJson('/api/exams/submit/1', ['answers' => [1 => 2, 2 => 3, 3 => 1]])
            ->assertOk()->assertJsonPath('score', 100);
        $this->postJson('/api/exams/start/1')->assertStatus(409);
        $this->assertDatabaseCount('exam_user', 1);
    }

    public function test_web_and_api_share_the_attempt_clock(): void
    {
        $student = $this->makeUser('student');
        $this->actingAs($student)->post('/exams/start/1')->assertRedirect('/exams/questions/1');
        $this->travel(3)->minutes();
        Sanctum::actingAs($student);
        $this->postJson('/api/exams/start/1')->assertOk()->assertJsonPath('remaining', 420);
        $this->travel(8)->minutes();
        $this->postJson('/api/exams/submit/1', ['answers' => [1 => 2]])
            ->assertStatus(409)->assertJsonPath('state', 'expired');
        // the attempt ended on the clock, and what was saved was graded rather
        // than dropped: closed, marked as timed out, and with a score
        $this->assertDatabaseHas('exam_user', ['exam_id' => 1, 'user_id' => $student->id, 'status' => 'closed', 'time_up' => true]);
        $this->assertNotNull(DB::table('exam_user')->where('user_id', $student->id)->first()->score);
    }

    public function test_api_attempt_routes_require_a_verified_student(): void
    {
        // wrong role: the same 404 a missing route gives, so the endpoint cannot be probed
        Sanctum::actingAs($this->makeUser('admin'));
        $this->postJson('/api/exams/start/1')->assertNotFound();
        // unverified: the verified middleware still answers 403, unchanged
        Sanctum::actingAs($this->makeUser('student', false));
        $this->postJson('/api/exams/start/1')->assertForbidden();
        $this->assertDatabaseCount('exam_user', 0);
    }

    public function test_web_review_is_available_only_after_the_current_attempt_is_submitted(): void
    {
        $this->actingAs($this->makeUser('student'));
        $this->post('/exams/start/1')->assertRedirect('/exams/questions/1');
        $this->get('/exams/questions/1')->assertOk()->assertDontSee(__('web.correctAnswer'));
        $this->get('/exams/result/1')->assertRedirect('/exams/show/1');
        $this->post('/exams/submit/1', ['answers' => [1 => 2]])->assertRedirect('/exams/result/1');
        $this->get('/exams/result/1')->assertOk()->assertSee('What symbol begins a variable name in PHP?')->assertSee(__('web.correctAnswer'));
        $this->assertDatabaseHas('exam_user', ['exam_id' => 1, 'status' => 'closed']);
        $exam = Exam::findOrFail(1);
        $student = auth()->user();
        $attempts = app(\App\Services\ExamAttempts::class);
        $attempts->setAvailability($student, $exam, true);
        $this->get('/exams/result/1')->assertRedirect('/exams/show/1');
        $attempts->start($student, $exam);
        // the reopened attempt is open, so there is no result to show yet
        $this->get('/exams/result/1')->assertRedirect('/exams/show/1');
        $attempts->grade($student, $exam, [1 => 2]);
        // that was the last attempt the exam allows, so the key comes back
        $this->get('/exams/result/1')->assertOk()->assertSee(__('web.correctAnswer'));
    }

    public function test_web_start_refuses_a_closed_attempt_and_the_exam_page_says_why(): void
    {
        $student = $this->makeUser('student');
        $this->actingAs($student);
        $student->exams()->attach(1, ['status' => 'closed', 'score' => 100]);
        $this->post('/exams/start/1')->assertRedirect('/exams/show/1');
        $this->get('/exams/show/1')->assertOk()->assertSee(__('web.examAlreadySubmitted'));
        Sanctum::actingAs($student);
        $this->postJson('/api/exams/start/1')->assertStatus(409)
            ->assertJsonPath('state', 'submitted')->assertJsonPath('message', __('web.examAlreadySubmitted'));
        $this->actingAs($student, 'web');
        $student->exams()->updateExistingPivot(1, ['score' => null]);
        $this->post('/exams/start/1')->assertRedirect('/exams/show/1');
        $this->get('/exams/show/1')->assertOk()->assertSee(__('web.examTimeEnded'));
        $student->exams()->updateExistingPivot(1, ['status' => 'opened', 'started_at' => now()->subMinutes(11)]);
        $this->post('/exams/start/1')->assertRedirect('/exams/show/1');
        $this->get('/exams/show/1')->assertOk()->assertSee(__('web.examTimeEnded'));
    }

    public function test_api_signup_uses_student_role_and_dispatches_registration_event(): void
    {
        \Illuminate\Support\Facades\Event::fake([\Illuminate\Auth\Events\Registered::class]);
        $password = 'synthetic-only-'.\Illuminate\Support\Str::random(16);
        $this->postJson('/api/register', [
            'name' => 'Fixture Student', 'email' => 'fixture@example.test',
            'password' => $password, 'password_confirmation' => $password,
        ])->assertCreated()->assertJsonStructure(['token']);
        $student = \App\Models\User::where('email', 'fixture@example.test')->firstOrFail();
        $this->assertSame('student', $student->role->name);
        $this->assertFalse($student->hasVerifiedEmail());
        \Illuminate\Support\Facades\Event::assertDispatched(\Illuminate\Auth\Events\Registered::class);
    }

    public function test_admin_reopens_a_student_attempt_with_a_fresh_clock(): void
    {
        $student = $this->makeUser('student');
        Sanctum::actingAs($student);
        $this->postJson('/api/exams/start/1')->assertOk();
        $this->postJson('/api/exams/submit/1', ['answers' => [1 => 2]])->assertOk();
        $admin = $this->makeUser('admin');
        $this->actingAs($admin, 'web');
        $this->post('/dashboard/students/open-exam/'.$student->id.'/1')->assertRedirect();
        $this->assertDatabaseHas('exam_user', ['user_id' => $student->id, 'started_at' => null, 'status' => 'opened']);
        Sanctum::actingAs($student);
        $this->postJson('/api/exams/start/1')->assertOk()->assertJsonPath('remaining', 600);
        $this->assertDatabaseCount('exam_user', 1);
    }

    public function test_inactive_exam_and_its_inactive_ancestors_are_filtered_in_web_and_api(): void
    {
        Exam::findOrFail(1)->update(['active' => false]);
        $this->get('/exams/show/1')->assertNotFound();
        $this->getJson('/api/exams/show/1')->assertNotFound();
        $this->get('/skills/show/1')->assertOk()->assertDontSee('Sample: PHP Basics');
        Exam::findOrFail(1)->update(['active' => true]);
        Skill::findOrFail(1)->update(['active' => false]);
        $this->get('/exams/show/1')->assertNotFound();
        $this->getJson('/api/skills/show/1')->assertNotFound();
        Skill::findOrFail(1)->update(['active' => true]);
        Cat::findOrFail(1)->update(['active' => false]);
        $this->get('/categories/show/1')->assertNotFound();
        $this->get('/skills/show/1')->assertNotFound();
        $this->getJson('/api/exams/show/1')->assertNotFound();
    }
}
