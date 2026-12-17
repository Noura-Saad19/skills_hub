<?php

namespace Tests\Feature;

use App\Models\Cat;
use App\Models\Exam;
use App\Models\Setting;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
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
        $this->assertSame(2, User::count(), 'the demo content creates exactly two accounts');

        foreach (config('demo.accounts') as $key => $account) {
            $user = User::where('email', $account['email'])->firstOrFail();
            $this->assertSame($account['role'], $user->role->name, "the demo $key account has its role");
            $this->assertNotNull($user->email_verified_at, "the demo $key account is already verified");
        }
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

    public function test_registration_is_closed_while_demo_mode_is_on(): void
    {
        config(['demo.enabled' => true]);
        $this->makeSettings();

        $this->get('/register')->assertNotFound();

        $this->post('/api/register', [
            'name' => 'Walk In',
            'email' => 'walk-in@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertNotFound();

        $this->assertSame(0, User::where('email', 'walk-in@example.test')->count(), 'no account was made');
    }

    public function test_registration_is_open_when_demo_mode_is_off(): void
    {
        $this->makeSettings();

        $this->get('/register')->assertOk();
    }

    public function test_password_recovery_is_closed_while_demo_mode_is_on(): void
    {
        config(['demo.enabled' => true]);
        $this->makeSettings();

        $this->get('/forgot-password')->assertNotFound();
        $this->post('/forgot-password', ['email' => 'someone@example.test'])->assertNotFound();
        $this->get('/reset-password/any-token')->assertNotFound();
        $this->post('/reset-password', [
            'token' => 'any-token',
            'email' => 'someone@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertNotFound();
    }

    public function test_password_recovery_is_open_when_demo_mode_is_off(): void
    {
        $this->makeSettings();

        $this->get('/forgot-password')->assertOk();
        $this->get('/reset-password/any-token')->assertOk();
    }

    public function test_the_forgot_password_link_is_gone_from_the_sign_in_page(): void
    {
        config(['demo.enabled' => true]);
        $this->makeSettings();

        $this->get('/login')->assertOk()->assertDontSee(url('forgot-password'), false);

        config(['demo.enabled' => false]);

        $this->get('/login')->assertOk()->assertSee(url('forgot-password'), false);
    }

    public function test_the_register_link_is_gone_from_the_public_pages_while_the_demo_is_on(): void
    {
        config(['demo.enabled' => true]);
        $this->makeSettings();

        $this->get('/')->assertOk()->assertDontSee(url('register'), false);
        $this->get('/login')->assertOk()->assertDontSee(url('register'), false);

        config(['demo.enabled' => false]);

        $this->get('/')->assertOk()->assertSee(url('register'), false);
    }

    public function test_both_demo_accounts_can_sign_in(): void
    {
        config(['demo.enabled' => true]);
        $this->makeSettings();
        $this->artisan('skills-hub:demo-seed')->assertExitCode(0);

        $this->post('/login', [
            'email' => config('demo.accounts.student.email'),
            'password' => config('demo.accounts.student.password'),
        ])->assertRedirect();

        $this->assertAuthenticated();
        $this->get('/profile')->assertOk();

        $this->post('/logout');
        $this->assertGuest();

        $this->post('/login', [
            'email' => config('demo.accounts.admin.email'),
            'password' => config('demo.accounts.admin.password'),
        ])->assertRedirect();

        $this->assertAuthenticated();
        $this->get('/dashboard')->assertOk();
    }

    public function test_seeding_again_leaves_a_changed_demo_password_alone(): void
    {
        config(['demo.enabled' => true]);
        $this->makeSettings();

        $this->artisan('skills-hub:demo-seed')->assertExitCode(0);

        $student = User::where('email', config('demo.accounts.student.email'))->firstOrFail();
        $student->forceFill(['password' => Hash::make('changed-by-the-visitor')])->save();

        $this->artisan('skills-hub:demo-seed')->assertExitCode(0);

        $this->assertSame(1, User::where('email', config('demo.accounts.student.email'))->count(), 'no second account');
        $this->assertTrue(Hash::check('changed-by-the-visitor', $student->fresh()->password), 'the changed password was kept');
    }

    public function test_the_shared_demo_exam_seeds_ten_attempts_with_the_pass_lock_off(): void
    {
        config(['demo.enabled' => true]);

        $this->artisan('skills-hub:demo-seed')->assertExitCode(0);

        $exam = Exam::firstOrFail();
        $this->assertSame(10, (int) $exam->attempts_allowed);
        $this->assertFalse($exam->lock_after_pass);
    }

    public function test_the_banner_links_to_one_click_login_without_printing_credentials(): void
    {
        config(['demo.enabled' => true]);
        $this->makeSettings();

        $home = $this->get('/')->assertOk()->assertSee(__('web.demoTryIt'))
            ->assertSee('href="'.url('login').'"', false);
        $login = $this->get('/login')->assertOk();

        foreach (config('demo.accounts') as $role => $account) {
            $login->assertSee('action="'.route('demo.login', $role).'"', false)
                ->assertSee(__('web.demoSignInAs', ['role' => __('web.demoRole'.ucfirst($role))]));
            $login->assertDontSee($account['email'])->assertDontSee($account['password']);
            $home->assertDontSee($account['email'])->assertDontSee($account['password']);
        }
    }

    public function test_the_dashboard_banner_does_not_print_credentials(): void
    {
        config(['demo.enabled' => true]);
        $this->makeSettings();
        $superadmin = $this->makeUser('superadmin');

        $page = $this->actingAs($superadmin)->get('/dashboard')->assertOk()
            ->assertSee(__('web.demoTryIt'));

        foreach (config('demo.accounts') as $account) {
            $page->assertDontSee($account['email'])->assertDontSee($account['password']);
        }
    }

    public function test_the_arabic_banner_and_sign_in_choices_are_localized_without_credentials(): void
    {
        config(['demo.enabled' => true]);
        $this->makeSettings();

        $home = $this->withSession(['lang' => 'ar'])->get('/')->assertOk()
            ->assertSee(__('web.demoTryIt', [], 'ar'));
        $login = $this->get('/login')->assertOk();

        foreach (config('demo.accounts') as $role => $account) {
            $login->assertSee(__('web.demoSignInAs', ['role' => __('web.demoRole'.ucfirst($role), [], 'ar')], 'ar'))
                ->assertDontSee($account['email'])->assertDontSee($account['password']);
            $home->assertDontSee($account['email'])->assertDontSee($account['password']);
        }
    }

    public function test_the_banner_prints_no_credentials_when_the_flag_is_off(): void
    {
        $this->makeSettings();

        $this->get('/')
            ->assertOk()
            ->assertDontSee(config('demo.accounts.student.email'))
            ->assertDontSee(config('demo.accounts.admin.password'));
    }

    public function test_the_reset_command_refuses_while_demo_mode_is_off(): void
    {
        $this->artisan('skills-hub:demo-reset')
            ->expectsOutput('Demo mode is off. Set DEMO_MODE=true in the environment, then run this command again.')
            ->assertExitCode(1);
    }

    public function test_the_reset_command_puts_the_demo_back(): void
    {
        config(['demo.enabled' => true]);
        $this->makeSettings();

        // a throwaway public folder: the reset deletes files, and a test must
        // never delete the uploads that are tracked in the repository
        $previous = public_path();
        $root = sys_get_temp_dir().'/skills-demo-reset-'.uniqid();
        File::makeDirectory($root.'/uploads/demo', 0700, true);
        File::makeDirectory($root.'/uploads/exams', 0700, true);
        file_put_contents($root.'/uploads/demo/demo-skill.jpg', 'demo');
        file_put_contents($root.'/uploads/exams/exam1.jpg', 'shipped');
        // the name the uploader gives a file a visitor uploads
        file_put_contents($root.'/uploads/8f14e45f-ceea-467a-9575-9b0d5c2b3f1a.png', 'visitor upload');
        // the names the repository ships, which must survive
        file_put_contents($root.'/uploads/skill1.jpg', 'shipped');
        file_put_contents($root.'/uploads/1661964464.png', 'shipped');
        file_put_contents($root.'/uploads/.htaccess', 'deny');
        $this->app->usePublicPath($root);

        try {
            $this->artisan('skills-hub:demo-seed')->assertExitCode(0);

            // what a week of strangers leaves behind
            $student = User::where('email', config('demo.accounts.student.email'))->firstOrFail();
            $student->forceFill(['password' => Hash::make('changed-by-the-visitor')])->save();
            $student->exams()->attach(Exam::firstOrFail()->id, ['status' => 'closed', 'score' => 100, 'attempts_used' => 10]);
            $this->assertDatabaseCount('exam_user', 1);
            User::forceCreate([
                'name' => 'Visitor',
                'email' => 'visitor@example.test',
                'password' => Hash::make('whatever'),
                'role_id' => $student->role_id,
            ]);
            Cat::create(['name' => json_encode(['en' => 'Visitor cat', 'ar' => 'تصنيف'])]);

            $this->artisan('skills-hub:demo-reset')->assertExitCode(0);

            $this->assertFileDoesNotExist($root.'/uploads/8f14e45f-ceea-467a-9575-9b0d5c2b3f1a.png', 'the visitor upload is gone');
            $this->assertFileExists($root.'/uploads/skill1.jpg', 'a shipped picture in the uploads root stays');
            $this->assertFileExists($root.'/uploads/1661964464.png', 'a shipped picture with an old-style name stays');
            $this->assertFileExists($root.'/uploads/exams/exam1.jpg', 'a shipped picture in a folder stays');
            $this->assertFileExists($root.'/uploads/demo/demo-skill.jpg', 'the demo picture stays');
            $this->assertFileExists($root.'/uploads/.htaccess', 'the uploads rules stay');
        } finally {
            $this->app->usePublicPath($previous);
            File::deleteDirectory($root);
        }

        $this->assertSame(2, User::count(), 'the two demo accounts and nobody else');
        $this->assertSame(1, Cat::count());
        $this->assertSame(1, Skill::count());
        $this->assertSame(1, Exam::count());
        $exam = Exam::firstOrFail();
        $this->assertSame(10, (int) $exam->attempts_allowed);
        $this->assertFalse($exam->lock_after_pass);
        $this->assertDatabaseCount('questions', 3);
        $this->assertDatabaseCount('exam_answers', 0);
        $this->assertDatabaseCount('exam_user', 0);

        foreach (config('demo.accounts') as $key => $account) {
            $user = User::where('email', $account['email'])->firstOrFail();
            $this->assertSame($account['role'], $user->role->name, "the $key role came back");
            $this->assertTrue(Hash::check($account['password'], $user->password), "the $key password came back");
        }

    }
}
