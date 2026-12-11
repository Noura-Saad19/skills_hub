<?php

namespace Tests\Feature;

use App\Models\Cat;
use App\Models\Exam;
use App\Models\Setting;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Demo mode is a flag, not a branch of the code.
 *
 * With DEMO_MODE off nothing changes: no banner, and the seeding command
 * refuses. With it on the site says it is a demo and one command builds the
 * sample content, using pictures that are already in the repository.
 */
class DemoModeTest extends TestCase
{
    use RefreshDatabase, Support;

    public function test_demo_mode_is_off_when_the_flag_is_unset(): void
    {
        $this->assertFalse(config('demo.enabled'));
    }

    public function test_the_site_says_nothing_about_a_demo_when_the_flag_is_off(): void
    {
        $this->makeSettings();

        $this->get('/')
            ->assertOk()
            ->assertDontSee('demo-banner', false)
            ->assertDontSee('This is a demo.');
    }

    public function test_the_banner_says_this_is_a_demo_when_the_flag_is_on(): void
    {
        config(['demo.enabled' => true]);
        $this->makeSettings();

        $this->get('/')
            ->assertOk()
            ->assertSee('demo-banner', false)
            ->assertSee(__('web.demoBanner'));
    }

    public function test_the_banner_is_arabic_on_the_arabic_site(): void
    {
        config(['demo.enabled' => true]);
        $this->makeSettings();

        $this->withSession(['lang' => 'ar'])
            ->get('/')
            ->assertOk()
            ->assertSee('هذه نسخة تجريبية للعرض');
    }

    public function test_the_dashboard_carries_the_banner_too(): void
    {
        config(['demo.enabled' => true]);
        $this->makeSettings();
        $superadmin = $this->makeUser('superadmin');

        $this->actingAs($superadmin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('demo-banner', false);
    }

    public function test_the_seed_command_refuses_while_demo_mode_is_off(): void
    {
        $this->artisan('skills-hub:demo-seed')
            ->expectsOutput('Demo mode is off. Set DEMO_MODE=true in the environment, then run this command again.')
            ->assertExitCode(1);

        $this->assertSame(0, Cat::count());
        $this->assertSame(0, Skill::count());
        $this->assertSame(0, Exam::count());
    }

    public function test_the_seed_command_builds_the_demo_content_and_can_run_twice(): void
    {
        config(['demo.enabled' => true]);

        $this->artisan('skills-hub:demo-seed')->assertExitCode(0);
        $this->artisan('skills-hub:demo-seed')->assertExitCode(0);

        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseCount('settings', 1);
        $this->assertDatabaseCount('cats', 1);
        $this->assertDatabaseCount('skills', 1);
        $this->assertDatabaseCount('exams', 1);
        $this->assertDatabaseCount('questions', 3);
        $this->assertSame(0, User::count(), 'the demo content creates no accounts');
    }

    public function test_the_demo_pictures_are_files_committed_to_the_repository(): void
    {
        config(['demo.enabled' => true]);

        $this->artisan('skills-hub:demo-seed')->assertExitCode(0);

        $images = [Skill::firstOrFail()->img, Exam::firstOrFail()->img];

        foreach ($images as $image) {
            $this->assertStringStartsWith('demo/', $image, 'the demo uses its own pictures, not an upload');
            $this->assertFileExists(public_path('uploads').'/'.$image);
        }
    }

    public function test_the_seeded_settings_row_is_the_only_one_the_pages_read(): void
    {
        config(['demo.enabled' => true]);

        $this->artisan('skills-hub:demo-seed')->assertExitCode(0);

        $this->assertSame(1, Setting::count());
        $this->get('/')->assertOk();
    }
}
