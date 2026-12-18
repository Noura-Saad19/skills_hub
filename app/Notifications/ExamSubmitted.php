<?php

namespace App\Notifications;

use App\Models\Exam;
use App\Models\User;

/**
 * A student handed an exam in, to every admin: who, which exam, and the grade.
 */
class ExamSubmitted extends SiteNotification
{
    public function __construct(private User $student, private Exam $exam, private $score)
    {
    }

    protected function title(): array
    {
        return ['en' => 'A student submitted an exam', 'ar' => 'سلّم طالب اختبارًا'];
    }

    protected function body(): array
    {
        $name = static::bilingual($this->exam);
        $score = rtrim(rtrim(number_format((float) $this->score, 2, '.', ''), '0'), '.');

        return [
            'en' => $this->student->name.' — '.$name['en'].', '.$score.'%.',
            'ar' => $this->student->name.' — '.$name['ar'].'، '.$score.'%.',
        ];
    }

    protected function icon(): string
    {
        return 'result';
    }

    protected function url(): string
    {
        return url('dashboard/students/show-scores/'.$this->student->id);
    }
}
