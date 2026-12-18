<?php

namespace App\Notifications;

use App\Models\Exam;
use App\Models\User;

/**
 * An attempt was closed by its own clock and graded from the saved answers, to
 * every admin: who, which exam, and the grade.
 */
class ExamClosedOnTime extends SiteNotification
{
    public function __construct(private User $student, private Exam $exam, private $score)
    {
    }

    protected function title(): array
    {
        return ['en' => 'An exam closed on time', 'ar' => 'انتهى وقت اختبار'];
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
        return 'clock';
    }

    protected function url(): string
    {
        return url('dashboard/students/show-scores/'.$this->student->id);
    }
}
