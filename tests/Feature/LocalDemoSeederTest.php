<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\LocalDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class LocalDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_fixtures_are_repeatable_and_create_no_accounts()
    {
        $this->app->instance('env', 'local');
        $this->seed(LocalDemoSeeder::class);
        $this->seed(LocalDemoSeeder::class);

        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseCount('settings', 1);
        $this->assertDatabaseCount('cats', 1);
        $this->assertDatabaseCount('skills', 1);
        $this->assertDatabaseCount('exams', 1);
        $this->assertDatabaseCount('questions', 3);
        $this->assertSame(0, User::count());
        $exam = Exam::firstOrFail();
        $this->assertSame('Sample: PHP Basics', $exam->name('en'));
        $this->assertSame('مثال: أساسيات PHP', $exam->name('ar'));
        // the contact page points at the demo admin's inbox, not at a placeholder
        $this->assertSame(config('demo.accounts.admin.email'), Setting::firstOrFail()->email);
        $this->assertSame('', (string) Setting::firstOrFail()->phone);
    }

    public function test_default_seeder_refuses_nonlocal_execution()
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('runs only in the local environment');
        $this->seed();
    }
}
