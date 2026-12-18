<?php

namespace App\Notifications;

use App\Models\Message;

/**
 * The support team wrote back on a message this student sent while signed in.
 *
 * Only a message that belongs to an account has a reader to tell; a visitor who
 * wrote without signing in is answered by email, which is the only address there
 * is for them.
 */
class MessageAnswered extends SiteNotification
{
    public function __construct(private Message $message)
    {
    }

    protected function title(): array
    {
        return [
            'en' => 'The support team answered your message',
            'ar' => 'رد فريق الدعم على رسالتك',
        ];
    }

    protected function body(): array
    {
        $subject = (string) ($this->message->subject ?: '—');

        return ['en' => 'Re: '.$subject, 'ar' => 'بخصوص: '.$subject];
    }

    protected function icon(): string
    {
        return 'message';
    }

    protected function url(): string
    {
        return url('profile/messages');
    }
}
