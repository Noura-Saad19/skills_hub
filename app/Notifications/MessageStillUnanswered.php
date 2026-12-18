<?php

namespace App\Notifications;

use App\Models\Message;

/**
 * A message has gone a day without an answer, to every admin.
 *
 * Written by the reminder command, once per message: the message carries the
 * moment it was reminded, so running the command again says nothing new.
 */
class MessageStillUnanswered extends SiteNotification
{
    public function __construct(private Message $message)
    {
    }

    protected function title(): array
    {
        return ['en' => 'A message is still unanswered', 'ar' => 'رسالة بلا رد حتى الآن'];
    }

    protected function body(): array
    {
        $subject = (string) ($this->message->subject ?: '—');

        return [
            'en' => $subject.' — '.$this->message->name.', a day old.',
            'ar' => $subject.' — '.$this->message->name.'، مضى عليها يوم.',
        ];
    }

    protected function icon(): string
    {
        return 'clock';
    }

    protected function url(): string
    {
        return url('dashboard/messages/show/'.$this->message->id);
    }
}
