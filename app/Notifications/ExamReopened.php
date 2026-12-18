<?php

namespace App\Notifications;

use App\Models\Exam;

/**
 * An admin opened an exam again for one student: an extra attempt, or an attempt
 * that was closed by hand.
 *
 * The student has no other way of knowing it happened, which is why this one is
 * worth a notice.
 */
class ExamReopened extends SiteNotification
{
    public function __construct(private Exam $exam)
    {
    }

    protected function title(): array
    {
        return ['en' => 'An exam was reopened for you', 'ar' => 'أُتيح لك اختبار من جديد'];
    }

    protected function body(): array
    {
        $name = static::bilingual($this->exam);

        return [
            'en' => $name['en'].' — you can sit it again.',
            'ar' => $name['ar'].' — يمكنك أداؤه مرة أخرى.',
        ];
    }

    protected function icon(): string
    {
        return 'exam';
    }

    protected function url(): string
    {
        return url('exams/show/'.$this->exam->id);
    }
}
