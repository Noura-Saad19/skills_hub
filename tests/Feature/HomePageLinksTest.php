<?php

namespace Tests\Feature;

use App\Models\Cat;
use App\Models\Exam;
use App\Models\Setting;
use Database\Seeders\LocalDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The homepage calls to action go somewhere, and the exams it lists exist.
 *
 * "Get Started!", "More Courses" and all eight cards linked to "#", so every one
 * of them did nothing, and the eight cards were pictures of exams the site did
 * not have.
 */
class HomePageLinksTest extends TestCase
{
    use RefreshDatabase, Support;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance('env', 'local');
        $this->seed(LocalDemoSeeder::class);
        $this->app->instance('env', 'testing');
    }

    public function test_the_popular_exams_are_the_exams_that_exist(): void
    {
        $exam = Exam::firstOrFail();

        $page = $this->get('/')->assertOk();

        $page->assertSee($exam->name('en'));
        $page->assertSee('href="'.url('exams/show/'.$exam->id).'"', false);
        // the old cards were the only "#" links in the list; the nav dropdown
        // keeps its own, which is a menu toggle and not a page
        $page->assertDontSee('class="course-title" href="#"', false);
    }

    public function test_get_started_leads_a_guest_to_sign_in(): void
    {
        $this->makeSettings();

        $this->get('/')->assertOk()
            ->assertSee('href="'.url('login').'"', false);
    }

    public function test_get_started_leads_a_student_to_their_profile(): void
    {
        $this->makeSettings();
        $student = $this->makeUser('student');

        $this->actingAs($student)->get('/')->assertOk()
            ->assertSee('href="'.url('profile').'"', false);
    }

    public function test_get_started_leads_an_admin_to_the_dashboard(): void
    {
        $this->makeSettings();
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->get('/')->assertOk()
            ->assertSee('href="'.url('dashboard').'"', false);
    }

    public function test_more_courses_opens_the_first_category(): void
    {
        $this->makeSettings();
        $cat = Cat::firstOrFail();

        $this->get('/')->assertOk()
            ->assertSee('href="'.url('categories/show/'.$cat->id).'"', false);
    }

    public function test_the_footer_carries_the_current_year(): void
    {
        $this->makeSettings();

        $page = $this->get('/')->assertOk();
        $page->assertSee('© '.date('Y'), false);
        $page->assertDontSee('2021', false);
    }

    public function test_the_contact_page_shows_the_address_it_has_and_no_empty_phone(): void
    {
        Setting::query()->delete();
        Setting::forceCreate(['email' => 'site@example.test', 'phone' => '']);

        $page = $this->get('/contact')->assertOk();
        $page->assertSee('site@example.test');
        $page->assertDontSee('contact@example.test');
        $page->assertDontSee('000-000-0000');
        $page->assertDontSee('fa-phone', false);
    }

    public function test_the_contact_page_shows_a_phone_number_when_one_is_set(): void
    {
        Setting::query()->delete();
        Setting::forceCreate(['email' => 'site@skillshub.test', 'phone' => '+20 100 000 0000']);

        $this->get('/contact')->assertOk()
            ->assertSee('+20 100 000 0000')
            ->assertSee('fa-phone', false);
    }
}
