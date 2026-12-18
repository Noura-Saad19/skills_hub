<?php

namespace App\Notifications;

use App\Models\Message;

/**
 * Somebody wrote to the site, to every admin.
 *
 * The message is already stored when this is written, so the link opens the
 * conversation rather than a form.
 */
class MessageReceived extends SiteNotification
{
    public function __construct(private Message $message)
    {
    }

    protected function title(): array
    {
        return ['en' => 'New message from a visitor', 'ar' => 'رسالة جديدة من زائر'];
    }

    protected function body(): array
    {
        $subject = (string) ($this->message->subject ?: '—');

        return [
            'en' => $subject.' — '.$this->message->name,
            'ar' => $subject.' — '.$this->message->name,
        ];
    }

    protected function icon(): string
    {
        return 'message';
    }

    protected function url(): string
    {
        return url('dashboard/messages/show/'.$this->message->id);
    }
}
