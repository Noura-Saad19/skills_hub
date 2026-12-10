<?php

namespace Database\Seeders;

use App\Models\Cat;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Skill;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LocalDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('LocalDemoSeeder runs only in the local environment. Use a dedicated local database.');
        }

        DB::transaction(function () {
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
        });
    }

    private function translated(string $english, string $arabic): string
    {
        return json_encode(['en' => $english, 'ar' => $arabic], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
