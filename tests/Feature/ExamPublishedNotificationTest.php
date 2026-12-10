<?php

namespace Tests\Feature;

use App\Events\ExamAddedEvent;
use App\Models\Cat;
use App\Models\Exam;
use App\Models\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * The "an exam was published" notice: a private channel only a signed-in
 * student may join, carrying enough for the toast to open the exam.
 * Synthetic rows only.
 */
class ExamPublishedNotificationTest extends TestCase
{
    use RefreshDatabase, Support;

    protected function setUp(): void
    {
        parent::setUp();
        $this->makeSettings();
        config([
            'broadcasting.default' => 'pusher',
            'broadcasting.connections.pusher.key' => 'test-key',
            'broadcasting.connections.pusher.secret' => 'test-secret',
            'broadcasting.connections.pusher.app_id' => '123456',
            'broadcasting.connections.pusher.options.cluster' => 'eu',
        ]);

        // Channel callbacks attach to whichever broadcaster is the default when
        // routes/channels.php runs, and the app boots with the null broadcaster
        // here. Re-running the file after switching the default is what makes
        // the callbacks land on the pusher connection the requests will use.
        require base_path('routes/channels.php');
    }

    private function exam(): Exam
    {
        $cat = Cat::create(['name' => json_encode(['en' => 'Sample cat', 'ar' => 'تصنيف'])]);

        $skill = Skill::create([
            'cat_id' => $cat->id,
            'name' => json_encode(['en' => 'Sample skill', 'ar' => 'مهارة']),
            'img' => 'x.png',
        ]);

        return Exam::create([
            'skill_id' => $skill->id,
            'name' => json_encode(['en' => 'Published exam', 'ar' => 'اختبار منشور']),
            'desc' => json_encode(['en' => 'Sample desc', 'ar' => 'وصف']),
            'img' => 'x.png',
            'question_no' => 1,
            'difficulty' => 2,
            'duration_mins' => 10,
            'active' => 1,
        ]);
    }

    private function authorizeChannel(): \Illuminate\Testing\TestResponse
    {
        return $this->post('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => 'private-notifications-channel',
        ]);
    }

    public function test_the_broadcasting_auth_endpoint_is_reachable()
    {
        $this->assertTrue(
            Route::has('broadcasting.auth') || collect(Route::getRoutes())->contains(function ($route) {
                return $route->uri() === 'broadcasting/auth' && in_array('POST', $route->methods());
            }),
            'POST /broadcasting/auth is not registered; the private channel cannot be authorized.'
        );
    }

    public function test_a_signed_in_student_is_authorized_on_the_private_channel()
    {
        $student = $this->makeUser('student');

        $response = $this->actingAs($student)->authorizeChannel();

        $response->assertOk();
        $this->assertNotEmpty($response->json('auth'));
    }

    public function test_a_guest_is_refused_on_the_private_channel()
    {
        $this->authorizeChannel()->assertForbidden();
    }

    public function test_an_admin_is_refused_on_the_private_channel()
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->authorizeChannel()->assertForbidden();
    }

    public function test_a_super_admin_is_refused_on_the_private_channel()
    {
        $superadmin = $this->makeUser('superadmin');

        $this->actingAs($superadmin)->authorizeChannel()->assertForbidden();
    }

    public function test_the_event_broadcasts_on_a_private_channel()
    {
        $exam = $this->exam();
        $event = new ExamAddedEvent($exam);

        $this->assertSame('private-notifications-channel', $event->broadcastOn()->name);
        $this->assertSame('exam-added', $event->broadcastAs());
    }

    public function test_the_event_payload_carries_the_exam_id_url_and_titles()
    {
        $exam = $this->exam();
        $payload = (new ExamAddedEvent($exam))->broadcastWith();

        $this->assertSame($exam->id, $payload['id']);
        $this->assertSame(url('exams/show/' . $exam->id), $payload['url']);
        $this->assertSame('Published exam', $payload['title']['en']);
        $this->assertSame('اختبار منشور', $payload['title']['ar']);
    }

    public function test_a_guest_page_renders_no_pusher_script()
    {
        $response = $this->get('/');

        $response->assertOk();
        $this->assertStringNotContainsString('js.pusher.com', $response->getContent());
        $this->assertStringNotContainsString('private-notifications-channel', $response->getContent());
    }

    public function test_the_login_page_renders_no_pusher_script()
    {
        $response = $this->get('/login');

        $response->assertOk();
        $this->assertStringNotContainsString('js.pusher.com', $response->getContent());
    }

    public function test_a_signed_in_student_gets_the_private_subscription()
    {
        $student = $this->makeUser('student');

        $response = $this->actingAs($student)->get('/');

        $response->assertOk();
        $this->assertStringContainsString('js.pusher.com', $response->getContent());
        $this->assertStringContainsString('private-notifications-channel', $response->getContent());
        $this->assertStringContainsString('broadcasting\/auth', $response->getContent());
        $this->assertStringContainsString('X-CSRF-Token', $response->getContent());
    }

    public function test_a_signed_in_admin_gets_no_pusher_script()
    {
        $admin = $this->makeUser('admin');

        $response = $this->actingAs($admin)->get('/');

        $response->assertOk();
        $this->assertStringNotContainsString('js.pusher.com', $response->getContent());
    }

    public function test_no_pusher_script_when_the_broadcaster_is_not_pusher()
    {
        config(['broadcasting.default' => 'null']);
        $student = $this->makeUser('student');

        $response = $this->actingAs($student)->get('/');

        $response->assertOk();
        $this->assertStringNotContainsString('js.pusher.com', $response->getContent());
    }

    public function test_no_pusher_script_without_a_configured_app()
    {
        config(['broadcasting.connections.pusher.key' => null]);
        $student = $this->makeUser('student');

        $response = $this->actingAs($student)->get('/');

        $response->assertOk();
        $this->assertStringNotContainsString('js.pusher.com', $response->getContent());
    }
}
