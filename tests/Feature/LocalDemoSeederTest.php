<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\LocalDemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Console\OutputStyle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\TestCase;

class LocalDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_run_creates_verified_dashboard_accounts_and_prints_their_passwords()
    {
        $output = $this->runLocalDemoSeeder();

        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseCount('settings', 1);
        $this->assertDatabaseCount('cats', 1);
        $this->assertDatabaseCount('skills', 1);
        $this->assertDatabaseCount('exams', 1);
        $this->assertDatabaseCount('questions', 3);
        $this->assertSame(2, User::count());

        $superadmin = User::where('email', 'superadmin@example.test')->firstOrFail();
        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $this->assertSame('superadmin', $superadmin->role->name);
        $this->assertSame('admin', $admin->role->name);
        $this->assertNotNull($superadmin->email_verified_at);
        $this->assertNotNull($admin->email_verified_at);

        $superadminPassword = $this->printedPassword($output, 'superadmin@example.test');
        $adminPassword = $this->printedPassword($output, 'admin@example.test');
        $this->assertNotSame($superadminPassword, $adminPassword);
        $this->assertTrue(Hash::check($superadminPassword, $superadmin->password));
        $this->assertTrue(Hash::check($adminPassword, $admin->password));

        $exam = Exam::firstOrFail();
        $this->assertSame('Sample: PHP Basics', $exam->name('en'));
        $this->assertSame('مثال: أساسيات PHP', $exam->name('ar'));
        $this->assertSame('contact@example.test', Setting::firstOrFail()->email);
    }

    public function test_rerunning_keeps_existing_passwords_and_prints_no_new_ones()
    {
        $this->runLocalDemoSeeder();
        $passwords = User::pluck('password', 'email')->all();

        $second = $this->runLocalDemoSeeder();

        $this->assertSame(2, User::count());
        $this->assertSame($passwords, User::pluck('password', 'email')->all());
        $this->assertStringContainsString('superadmin@example.test already exists, password left unchanged', $second);
        $this->assertStringContainsString('admin@example.test already exists, password left unchanged', $second);
        $this->assertStringNotContainsString('password:', $second);
    }

    public function test_default_seeder_refuses_nonlocal_execution()
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('runs only in the local environment');
        $this->seed();
    }

    private function runLocalDemoSeeder(): string
    {
        $this->app->instance('env', 'local');

        $output = new BufferedOutput;
        $command = new class extends Command {
            protected $signature = 'test:local-demo-seeder';

            protected $description = 'Test harness that runs LocalDemoSeeder and keeps its output';

            public function handle()
            {
                return 0;
            }
        };
        $command->setLaravel($this->app);
        $command->setOutput(new OutputStyle(new ArrayInput([]), $output));

        (new LocalDemoSeeder)->setContainer($this->app)->setCommand($command)->run();

        return $output->fetch();
    }

    private function printedPassword(string $output, string $email): string
    {
        $pattern = '/(?m)^\s*'.preg_quote($email, '/').'\s+password: (\S+)$/';
        $this->assertMatchesRegularExpression($pattern, $output);
        preg_match($pattern, $output, $matches);

        return $matches[1];
    }
}
