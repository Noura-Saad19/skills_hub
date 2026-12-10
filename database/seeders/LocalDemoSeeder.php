<?php

namespace Database\Seeders;

use App\Models\Cat;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class LocalDemoSeeder extends Seeder
{
    /**
     * Local-only dashboard accounts. Passwords are generated on every run and
     * printed to the console once, so no password lives in the repository.
     *
     * @var array<int, array{role: string, name: string, email: string}>
     */
    private const ACCOUNTS = [
        ['role' => 'superadmin', 'name' => 'Local Super Admin', 'email' => 'superadmin@example.test'],
        ['role' => 'admin', 'name' => 'Local Admin', 'email' => 'admin@example.test'],
    ];

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('LocalDemoSeeder runs only in the local environment. Use a dedicated local database.');
        }

        $accounts = DB::transaction(function () {
            foreach (['superadmin', 'admin', 'student'] as $name) {
                Role::firstOrCreate(['name' => $name]);
            }

            if (! Setting::exists()) {
                Setting::create(['email' => 'contact@example.test', 'phone' => '000-000-0000']);
            }

            $category = Cat::firstOrCreate(['name' => $this->translated('Sample: Programming', 'مثال: البرمجة')], [
                'active' => true,
            ]);

            $skill = Skill::firstOrCreate([
                'cat_id' => $category->id,
                'name' => $this->translated('Sample: PHP', 'مثال: لغة PHP'),
            ], ['img' => 'skills-hub-local-sample.svg', 'active' => true]);

            $questions = [
                ['What symbol begins a variable name in PHP?', ['#', '$', '@', '%'], 2],
                ['Which keyword returns a value from a function?', ['break', 'continue', 'return', 'include'], 3],
                ['Which type represents true and false?', ['Boolean', 'String', 'Integer', 'Array'], 1],
            ];

            $exam = Exam::firstOrCreate([
                'skill_id' => $skill->id,
                'name' => $this->translated('Sample: PHP Basics', 'مثال: أساسيات PHP'),
            ], [
                'desc' => $this->translated('Three questions to try the local exam flow.', 'ثلاثة أسئلة لتجربة الاختبار محليًا.'),
                'img' => 'skills-hub-local-sample.svg',
                'question_no' => count($questions),
                'difficulty' => 1,
                'duration_mins' => 10,
                'active' => true,
            ]);

            foreach ($questions as [$title, $options, $answer]) {
                Question::firstOrCreate(['exam_id' => $exam->id, 'title' => $title], [
                    'option_1' => $options[0],
                    'option_2' => $options[1],
                    'option_3' => $options[2],
                    'option_4' => $options[3],
                    'right_ans' => $answer,
                ]);
            }

            return $this->createLocalAccounts();
        });

        $this->reportAccounts($accounts);
    }

    /**
     * Create the local super admin and admin if they are missing. An account
     * that already exists keeps its password, so rerunning the seeder never
     * locks anyone out of an account they already use.
     *
     * @return array<int, array{email: string, password: string|null}>
     */
    private function createLocalAccounts(): array
    {
        $accounts = [];

        foreach (self::ACCOUNTS as $account) {
            if (User::where('email', $account['email'])->exists()) {
                $accounts[] = ['email' => $account['email'], 'password' => null];
                continue;
            }

            $role = Role::where('name', $account['role'])->firstOrFail();
            $password = $this->newPassword();

            User::forceCreate([
                'name' => $account['name'],
                'email' => $account['email'],
                'password' => Hash::make($password),
                'role_id' => $role->id,
                'email_verified_at' => now(),
            ]);

            $accounts[] = ['email' => $account['email'], 'password' => $password];
        }

        return $accounts;
    }

    /**
     * @param  array<int, array{email: string, password: string|null}>  $accounts
     */
    private function reportAccounts(array $accounts): void
    {
        if ($this->command === null) {
            return;
        }

        $output = $this->command->getOutput();
        $output->writeln('<info>Local demo accounts:</info>');

        $created = 0;

        foreach ($accounts as $account) {
            if ($account['password'] === null) {
                $output->writeln(sprintf('  %s already exists, password left unchanged', $account['email']));

                continue;
            }

            $created++;
            $output->writeln(sprintf('  %s  password: %s', $account['email'], $account['password']));
        }

        if ($created > 0) {
            $output->writeln('Passwords are generated per run and are not stored in the repository.');
        }
    }

    private function newPassword(): string
    {
        return Str::random(16).random_int(1000, 9999).'!';
    }

    private function translated(string $english, string $arabic): string
    {
        return json_encode(['en' => $english, 'ar' => $arabic], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
