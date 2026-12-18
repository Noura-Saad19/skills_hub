<?php

namespace App\Notifications;

use App\Models\Cat;

/**
 * A new category is open on the site, to every student.
 */
class CategoryPublished extends SiteNotification
{
    public function __construct(private Cat $cat)
    {
    }

    protected function title(): array
    {
        $name = static::bilingual($this->cat);

        return ['en' => 'New category: '.$name['en'], 'ar' => 'تصنيف جديد: '.$name['ar']];
    }

    protected function body(): array
    {
        return [
            'en' => 'A new category is open on the site.',
            'ar' => 'أصبح تصنيف جديد متاحًا على الموقع.',
        ];
    }

    protected function icon(): string
    {
        return 'category';
    }

    protected function url(): string
    {
        return url('categories/show/'.$this->cat->id);
    }
}
