<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\Message;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The dashboard lists that grow, and the search box on the ones that get long.
 *
 * Students and admins used to load every row with no pager at all: the page got
 * slower and taller with every account. No dashboard list had a search box,
 * while the public pages did.
 */
class AdminListPagingTest extends TestCase
{
    use RefreshDatabase, Support;

    private function admin(): User
    {
        return $this->makeUser('admin');
    }

    public function test_students_are_paginated_fifteen_at_a_time(): void
    {
        $role = Role::firstOrCreate(['name' => 'student']);
        for ($i = 1; $i <= 20; $i++) {
            User::forceCreate([
                'name' => 'Student '.$i,
                'email' => 'student'.$i.'@example.test',
                'password' => bcrypt('x'),
                'role_id' => $role->id,
                'email_verified_at' => now(),
            ]);
        }

        $page = $this->actingAs($this->admin())->get('/dashboard/students')->assertOk();

        // newest first, so page one holds 20 down to 6
        $page->assertSee('Student 20');
        $page->assertDontSee('Student 5');
        $page->assertSee('page=2', false);

        $this->get('/dashboard/students?page=2')->assertOk()->assertSee('Student 5');
    }

    public function test_students_can_be_found_by_name_or_address(): void
    {
        $role = Role::firstOrCreate(['name' => 'student']);
        User::forceCreate([
            'name' => 'Mona Adel', 'email' => 'mona@example.test', 'password' => bcrypt('x'),
            'role_id' => $role->id, 'email_verified_at' => now(),
        ]);
        User::forceCreate([
            'name' => 'Tarek Adel', 'email' => 'tarek@example.test', 'password' => bcrypt('x'),
            'role_id' => $role->id, 'email_verified_at' => now(),
        ]);

        $page = $this->actingAs($this->admin())->get('/dashboard/students?q=mona')->assertOk();

        $page->assertSee('Mona Adel');
        $page->assertDontSee('Tarek Adel');
        // the term stays in the box after the search
        $page->assertSee('value="mona"', false);

        // and the address finds the same row
        $this->get('/dashboard/students?q=tarek@')->assertOk()
            ->assertSee('Tarek Adel')
            ->assertDontSee('Mona Adel');
    }

    public function test_admins_are_paginated_too(): void
    {
        $role = Role::firstOrCreate(['name' => 'admin']);
        for ($i = 1; $i <= 18; $i++) {
            User::forceCreate([
                'name' => 'Admin '.$i, 'email' => 'admin'.$i.'@example.test',
                'password' => bcrypt('x'), 'role_id' => $role->id, 'email_verified_at' => now(),
            ]);
        }

        // the admins list is the superadmin's page
        $superAdmin = $this->makeUser('superadmin');

        $page = $this->actingAs($superAdmin)->get('/dashboard/admins')->assertOk();

        $page->assertSee('page=2', false);
        $this->get('/dashboard/admins?page=2')->assertOk();
    }

    public function test_exams_can_be_found_by_either_name(): void
    {
        $this->app->instance('env', 'local');
        $this->seed(\Database\Seeders\LocalDemoSeeder::class);
        $this->app->instance('env', 'testing');

        $exam = Exam::firstOrFail();
        Exam::create([
            'skill_id' => $exam->skill_id,
            'name' => json_encode(['en' => 'Another exam', 'ar' => 'اختبار آخر']),
            'desc' => json_encode(['en' => 'd', 'ar' => 'د']),
            'img' => 'skills-hub-local-sample.svg', 'question_no' => 0, 'difficulty' => 1,
            'duration_mins' => 10, 'attempts_allowed' => 1, 'active' => true,
        ]);

        $page = $this->actingAs($this->admin())->get('/dashboard/exams?q=أساسيات')->assertOk();
        $page->assertSee('Sample: PHP Basics');
        $page->assertDontSee('Another exam');

        $this->get('/dashboard/exams?q=Another')->assertOk()
            ->assertSee('Another exam')
            ->assertDontSee('Sample: PHP Basics');
    }

    public function test_messages_can_be_found_by_sender_or_subject(): void
    {
        Message::create(['name' => 'Sara', 'email' => 'sara@example.test', 'subject' => 'Fees', 'body' => 'x']);
        Message::create(['name' => 'Omar', 'email' => 'omar@example.test', 'subject' => 'Schedule', 'body' => 'y']);

        $page = $this->actingAs($this->admin())->get('/dashboard/messages?q=Fees')->assertOk();
        $page->assertSee('Sara');
        $page->assertDontSee('Omar');

        $this->get('/dashboard/messages?q=omar')->assertOk()
            ->assertSee('Omar')
            ->assertDontSee('Sara');
    }
}
