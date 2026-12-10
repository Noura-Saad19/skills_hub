<?php

namespace Database\Seeders;

use App\Models\Cat;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Role;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Adds what the repo's own seeders do not:
 * - marks the seeded super admin (demo@admin.com) as verified, because every
 *   /dashboard route sits behind the "verified" middleware
 * - creates a verified admin and a verified student
 * - creates one readable exam with real questions, "PHP Basics"
 *
 * Safe to run more than once.
 *
 * Register it at the END of the $this->call([...]) list in DatabaseSeeder,
 * after CatSeeder, then: php artisan migrate --seed
 * Or run it alone:          php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run()
    {
        $this->verifySuperAdmin();

        $this->makeUser('Demo Admin', 'admin@demo.com', 'admin');
        $this->makeUser('Demo Student', 'student@demo.com', 'student');

        $this->makeExam();
    }

    /**
     * UserSeeder creates demo@admin.com without email_verified_at, and every
     * dashboard route needs a verified account, so without this the super
     * admin login bounces to the verify-email page.
     */
    private function verifySuperAdmin()
    {
        $superAdmin = User::where('email', 'demo@admin.com')->first();

        // If the database was seeded before the account was renamed, fall back
        // to whichever super admin exists.
        if (! $superAdmin) {
            $superAdminRole = Role::where('name', 'superadmin')->first();

            if ($superAdminRole) {
                $superAdmin = User::where('role_id', $superAdminRole->id)->first();
            }
        }

        if ($superAdmin && $superAdmin->email_verified_at === null) {
            $superAdmin->forceFill(['email_verified_at' => now()])->save();
        }
    }

    /**
     * @param  string  $roleName  role name from RoleSeeder: admin or student
     */
    private function makeUser($name, $email, $roleName)
    {
        $role = Role::where('name', $roleName)->first();

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make('password'),
                'role_id' => $role ? $role->id : null,
            ]
        );

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return $user;
    }

    /**
     * One small exam with five real questions, so the student side shows
     * something readable instead of Faker text.
     *
     * Names and descriptions are JSON with en/ar keys, like the factories.
     */
    private function makeExam()
    {
        $cat = Cat::firstOrCreate(
            ['name' => json_encode(['en' => 'Programming', 'ar' => 'البرمجة'])]
        );

        $skill = Skill::firstOrCreate(
            [
                'cat_id' => $cat->id,
                'name' => json_encode(['en' => 'PHP', 'ar' => 'بي إتش بي']),
            ],
            ['img' => 'skills/1.png']
        );

        $examName = json_encode(['en' => 'PHP Basics', 'ar' => 'أساسيات PHP']);

        $exam = Exam::firstOrCreate(
            ['skill_id' => $skill->id, 'name' => $examName],
            [
                'desc' => json_encode([
                    'en' => 'Five questions on PHP basics: syntax, variables, arrays and loops.',
                    'ar' => 'خمسة أسئلة في أساسيات PHP: الصيغة والمتغيرات والمصفوفات والحلقات.',
                ]),
                'img' => 'exams/1.png',
                'question_no' => 5,
                'difficulty' => 2,
                'duration_mins' => 15,
                'active' => true,
            ]
        );

        if ($exam->questions()->count() > 0) {
            return;
        }

        $questions = [
            [
                'title' => 'What does PHP stand for?',
                'option_1' => 'PHP: Hypertext Preprocessor',
                'option_2' => 'Personal Home Page',
                'option_3' => 'Private Hosting Platform',
                'option_4' => 'Preprocessed Hypertext Page',
                'right_ans' => 1,
            ],
            [
                'title' => 'Which symbol starts a variable name in PHP?',
                'option_1' => '#',
                'option_2' => '$',
                'option_3' => '@',
                'option_4' => '&',
                'right_ans' => 2,
            ],
            [
                'title' => 'Which function counts the elements of an array?',
                'option_1' => 'size()',
                'option_2' => 'length()',
                'option_3' => 'count()',
                'option_4' => 'total()',
                'right_ans' => 3,
            ],
            [
                'title' => 'Which loop is meant for walking through an array with its keys and values?',
                'option_1' => 'for',
                'option_2' => 'while',
                'option_3' => 'do...while',
                'option_4' => 'foreach',
                'right_ans' => 4,
            ],
            [
                'title' => 'What does echo do?',
                'option_1' => 'Prints output',
                'option_2' => 'Reads input',
                'option_3' => 'Declares a variable',
                'option_4' => 'Imports a file',
                'right_ans' => 1,
            ],
        ];

        foreach ($questions as $question) {
            Question::create([
                'exam_id' => $exam->id,
                'title' => $question['title'],
                'option_1' => $question['option_1'],
                'option_2' => $question['option_2'],
                'option_3' => $question['option_3'],
                'option_4' => $question['option_4'],
                'right_ans' => $question['right_ans'],
            ]);
        }
    }
}
