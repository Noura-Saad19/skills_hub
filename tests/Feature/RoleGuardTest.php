<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A signed-in user without the right role must not be able to tell a page they may
 * not see from a page that does not exist.
 */
class RoleGuardTest extends TestCase
{
    use RefreshDatabase, Support;

    protected function setUp(): void
    {
        parent::setUp();
        $this->makeSettings();
    }

    public function test_a_student_asking_for_the_dashboard_gets_a_404()
    {
        $student = $this->makeUser('student');

        $response = $this->actingAs($student)->get('/dashboard');
        $response->assertNotFound();
        $response->assertSee(__('web.notFoundTitle', [], 'en'));
    }

    public function test_an_admin_asking_for_the_super_admin_area_gets_a_404()
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->get('/dashboard/admins')->assertNotFound();
        $this->actingAs($admin)->get('/dashboard/admins/create')->assertNotFound();
    }

    public function test_the_allowed_roles_still_get_their_pages()
    {
        $student = $this->makeUser('student');
        $admin = $this->makeUser('admin');
        $superadmin = $this->makeUser('superadmin');

        $this->actingAs($student)->get('/profile')->assertOk();
        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/dashboard/categories')->assertOk();
        $this->actingAs($superadmin)->get('/dashboard/admins')->assertOk();
    }

    public function test_a_guest_is_still_sent_to_the_login_page()
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/profile')->assertRedirect(route('login'));
    }

    public function test_an_unverified_user_is_still_sent_to_the_verification_notice()
    {
        $student = $this->makeUser('student', false);

        $response = $this->actingAs($student)->get('/profile');
        $response->assertRedirect();
        $this->assertStringContainsString('/email/verify', $response->headers->get('Location'));
    }

    public function test_a_guest_cannot_start_or_submit_an_exam()
    {
        $this->post('/exams/start/1')->assertRedirect(route('login'));
        $this->post('/exams/submit/1')->assertRedirect(route('login'));
        $this->assertDatabaseCount('exam_user', 0);
    }

    public function test_the_api_exam_questions_need_a_token()
    {
        $this->getJson('/api/exams/show-questions/1')->assertStatus(401);
    }

    public function test_a_json_caller_gets_a_404_and_not_a_403()
    {
        $student = $this->makeUser('student');
        $admin = $this->makeUser('admin');

        $this->actingAs($student)->getJson('/dashboard')->assertNotFound();
        $this->actingAs($admin)->getJson('/dashboard/admins')->assertNotFound();
        $this->actingAs($admin)->getJson('/profile')->assertNotFound();
    }

    public function test_the_404_from_a_role_guard_speaks_the_page_language()
    {
        $student = $this->makeUser('student');
        $this->from('/')->get('/lang/set/ar')->assertRedirect();

        $response = $this->actingAs($student)->get('/dashboard');
        $response->assertNotFound();
        $response->assertSee(__('web.notFoundTitle', [], 'ar'));
    }

    public function test_the_navigation_never_offers_a_page_the_role_cannot_open()
    {
        $student = $this->makeUser('student');
        $admin = $this->makeUser('admin');
        $superadmin = $this->makeUser('superadmin');

        // the public navbar offers the profile to students only
        $this->actingAs($student)->get('/')->assertOk()
            ->assertSee('href="' . url('profile') . '"', false);
        $this->actingAs($admin)->get('/')->assertOk()
            ->assertDontSee('href="' . url('profile') . '"', false);

        // the dashboard sidebar offers the admins area to a super admin only
        $this->actingAs($superadmin)->get('/dashboard')->assertOk()
            ->assertSee('href="' . url('/dashboard/admins') . '"', false);
        $this->actingAs($admin)->get('/dashboard')->assertOk()
            ->assertDontSee('href="' . url('/dashboard/admins') . '"', false);
    }
}
