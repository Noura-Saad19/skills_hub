<?php

namespace App\Notifications;

use App\Models\Exam;

/**
 * The student's attempt was closed because its clock ran out, and graded from the
 * answers that were saved.
 *
 * Written only on that path. A student who hands the exam in sees the grade on the
 * result page the moment they submit, so a notice about it would be noise; one
 * whose time ran out while they were away has seen nothing, and this is how they
 * find out.
 */
class AttemptGradedAfterTime extends SiteNotification
{
    public function __construct(private Exam $exam, private $score)
    {
    }

    protected function title(): array
    {
        return [
            'en' => 'Your attempt was graded after the time ran out',
            'ar' => 'صُحّح محاولتك بعد انتهاء الوقت',
        ];
    }

    protected function body(): array
    {
        $name = static::bilingual($this->exam);
        $score = rtrim(rtrim(number_format((float) $this->score, 2, '.', ''), '0'), '.');

        return [
            'en' => $name['en'].' — '.$score.'%.',
            'ar' => $name['ar'].' — '.$score.'%.',
        ];
    }

    protected function icon(): string
    {
        return 'result';
    }

    protected function url(): string
    {
        return url('exams/result/'.$this->exam->id);
    }
}
