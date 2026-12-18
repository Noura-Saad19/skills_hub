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

/**
 * The sample content a demo installation shows.
 *
 * This is the one dataset behind both entry points: the local fixtures, which
 * refuse to run outside APP_ENV=local, and skills-hub:demo-seed, which refuses
 * to run unless DEMO_MODE is on.
 *
 * Two rules shape it. Running it twice leaves one copy of everything, because
 * every row is looked up before it is written. And its pictures are files
 * committed under public/uploads/demo, so a demo never depends on an image
 * uploaded at runtime, which a host with an ephemeral filesystem would lose.
 */
class DemoSeeder extends Seeder
{
    public const SKILL_IMAGE = 'demo/demo-skill.jpg';

    public const EXAM_IMAGE = 'demo/demo-exam.jpg';

    public function run(): void
    {
        DB::transaction(function () {
            $roles = [];

            foreach (['superadmin', 'admin', 'student'] as $name) {
                $roles[$name] = Role::firstOrCreate(['name' => $name]);
            }

            // The demo student. The banner prints these credentials, so the
            // account has to exist for anyone who opens the link. It is made
            // only while demo mode is on, which keeps the local fixtures free
            // of accounts, and an account that already exists is left as it is,
            // so a password changed on the demo survives the next seed run.
            if (config('demo.enabled')) {
                foreach (config('demo.accounts') as $account) {
                    $this->demoAccount($roles[$account['role']], $account);
                }
            }

            if (! Setting::exists()) {
                // the demo admin's address is a real inbox inside this installation,
                // so the contact page shows something that leads somewhere instead of
                // contact@example.test and a 000-000-0000 phone number
                Setting::create([
                    'name' => \App\Support\Site::DEFAULT_NAME,
                    'primary_color' => \App\Support\Site::DEFAULT_COLOR,
                    'email' => config('demo.accounts.admin.email'),
                    'phone' => '',
                ]);
            }

            $category = Cat::firstOrCreate(['name' => $this->translated('Sample: Programming', 'مثال: البرمجة')], [
                'active' => true,
            ]);

            $skill = Skill::firstOrCreate([
                'cat_id' => $category->id,
                'name' => $this->translated('Sample: PHP', 'مثال: لغة PHP'),
            ], ['img' => self::SKILL_IMAGE, 'active' => true]);

            $questions = [
                ['What symbol begins a variable name in PHP?', ['#', '$', '@', '%'], 2],
                ['Which keyword returns a value from a function?', ['break', 'continue', 'return', 'include'], 3],
                ['Which type represents true and false?', ['Boolean', 'String', 'Integer', 'Array'], 1],
            ];

            $exam = Exam::firstOrCreate([
                'skill_id' => $skill->id,
                'name' => $this->translated('Sample: PHP Basics', 'مثال: أساسيات PHP'),
            ], [
                'desc' => $this->translated('Three questions to try the exam flow.', 'ثلاثة أسئلة لتجربة مسار الاختبار.'),
                'img' => self::EXAM_IMAGE,
                'question_no' => count($questions),
                'difficulty' => 1,
                'duration_mins' => 10,
                // on a demo the exam takes several attempts, so one visitor does
                // not use it up for the next one; the local fixtures keep the
                // default of one
                'attempts_allowed' => config('demo.enabled') ? 10 : 1,
                'lock_after_pass' => ! config('demo.enabled'),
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
        });
    }

    /**
     * An account a visitor signs in with on a demo.
     *
     * An account that already exists is left as it is, so a password changed on
     * the demo survives the next seed run. skills-hub:demo-reset is the command
     * that puts the accounts back.
     */
    private function demoAccount(Role $role, array $account): void
    {
        if (User::where('email', $account['email'])->exists()) {
            return;
        }

        User::forceCreate([
            'name' => $account['name'],
            'email' => $account['email'],
            'password' => Hash::make($account['password']),
            'role_id' => $role->id,
            'email_verified_at' => now(),
        ]);
    }

    private function translated(string $english, string $arabic): string
    {
        return json_encode(['en' => $english, 'ar' => $arabic], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
