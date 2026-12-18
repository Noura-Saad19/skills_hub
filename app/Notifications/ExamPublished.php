<?php

namespace App\Notifications;

use App\Models\Exam;

/**
 * A new exam is on the site, to every student who can sit it.
 *
 * Written when the admin's form actually created the exam, never before, and
 * read from the student's own relation afterwards: a notice is only ever shown
 * to the reader it was written for.
 */
class ExamPublished extends SiteNotification
{
    public function __construct(private Exam $exam)
    {
    }

    protected function title(): array
    {
        $name = static::bilingual($this->exam);

        return ['en' => 'New exam: '.$name['en'], 'ar' => 'اختبار جديد: '.$name['ar']];
    }

    protected function body(): array
    {
        $skill = static::bilingual($this->exam->skill);

        return [
            'en' => 'Added to '.$skill['en'].'.',
            'ar' => 'أُضيف إلى '.$skill['ar'].'.',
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
