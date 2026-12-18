<?php

namespace App\Notifications;

use App\Models\User;

/**
 * A new student account was created, to every admin.
 */
class StudentRegistered extends SiteNotification
{
    public function __construct(private User $student)
    {
    }

    protected function title(): array
    {
        return ['en' => 'A new student registered', 'ar' => 'سجّل طالب جديد'];
    }

    protected function body(): array
    {
        return [
            'en' => $this->student->name.' — '.$this->student->email,
            'ar' => $this->student->name.' — '.$this->student->email,
        ];
    }

    protected function icon(): string
    {
        return 'student';
    }

    protected function url(): string
    {
        return url('dashboard/students');
    }
}
