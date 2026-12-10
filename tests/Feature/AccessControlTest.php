<?php

namespace Tests\Feature;

use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase, Support;

    public function test_guest_is_sent_to_login_for_the_dashboard()
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_guest_cannot_start_or_submit_an_exam()
    {
        $this->post('/exams/start/1')->assertRedirect('/login');
        $this->post('/exams/submit/1')->assertRedirect('/login');
    }

    public function test_student_cannot_open_the_dashboard()
    {
        $this->actingAs($this->makeUser('student'))
            ->get('/dashboard')
            ->assertRedirect('/');
    }

    public function test_student_cannot_open_the_admins_page()
    {
        $this->actingAs($this->makeUser('student'))
            ->get('/dashboard/admins')
            ->assertRedirect('/');
    }

    public function test_plain_admin_cannot_open_the_superadmin_pages()
    {
        $this->actingAs($this->makeUser('admin'))
            ->get('/dashboard/admins')
            ->assertRedirect('/');
    }

    public function test_unverified_student_is_sent_to_email_verification()
    {
        $this->actingAs($this->makeUser('student', false))
            ->get('/profile')
            ->assertRedirect('/email/verify');
    }

    public function test_admin_cannot_open_the_student_profile()
    {
        // The student middleware expects this catalogue role to exist.
        Role::firstOrCreate(['name' => 'student']);

        $this->actingAs($this->makeUser('admin'))
            ->get('/profile')
            ->assertRedirect('/');
    }

    public function test_api_exam_questions_need_a_token()
    {
        $this->getJson('/api/exams/show-questions/1')->assertStatus(401);
    }
}
