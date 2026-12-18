<?php

namespace App\Notifications;

use App\Models\Skill;

/**
 * A new skill was added under a category, to every student.
 */
class SkillPublished extends SiteNotification
{
    public function __construct(private Skill $skill)
    {
    }

    protected function title(): array
    {
        $name = static::bilingual($this->skill);

        return ['en' => 'New skill: '.$name['en'], 'ar' => 'مهارة جديدة: '.$name['ar']];
    }

    protected function body(): array
    {
        $cat = static::bilingual($this->skill->cat);

        return [
            'en' => 'Added to '.$cat['en'].'.',
            'ar' => 'أُضيفت إلى '.$cat['ar'].'.',
        ];
    }

    protected function icon(): string
    {
        return 'skill';
    }

    protected function url(): string
    {
        return url('skills/show/'.$this->skill->id);
    }
}
