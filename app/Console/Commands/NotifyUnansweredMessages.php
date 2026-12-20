<?php

namespace App\Console\Commands;

use App\Models\Message;
use App\Notifications\MessageStillUnanswered;
use App\Support\NotificationAudience;
use Illuminate\Console\Command;

/**
 * Remind the admins about a message nobody has answered.
 *
 * The reminder is a clock, not an event: nothing happens at the moment a message
 * becomes a day old, so this command is what looks. Each message is reminded once
 * — the column it writes is the mark — so running it every hour says the same
 * thing once rather than twenty-four times.
 *
 * A message that was answered before the reminder ran is left alone: the answer is
 * the point, and a reminder about it would be a lie.
 */
class NotifyUnansweredMessages extends Command
{
    protected $signature = 'skills-hub:notify-unanswered
                            {--hours= : How old a message has to be before it is worth a reminder, in hours}';

    protected $description = 'Tell the admins about a message that has gone unanswered';

    public function handle(): int
    {
        // the option wins when it is given, so a single run can be tried by hand;
        // otherwise the site's own setting decides, and that is what the schedule
        // uses
        $hours = max(1, (int) ($this->option('hours') ?: config('reminders.unanswered_hours', 24)));

        $waiting = Message::query()
            ->whereNull('answered_at')
            ->whereNull('reminded_at')
            ->where('created_at', '<=', now()->subHours($hours))
            ->orderBy('id')
            ->get();

        if ($waiting->isEmpty()) {
            $this->info('No message has been waiting '.$hours.' hours without an answer.');

            return 0;
        }

        $admins = NotificationAudience::admins();

        foreach ($waiting as $message) {
            NotificationAudience::send($admins, new MessageStillUnanswered($message));

            $message->forceFill(['reminded_at' => now()])->save();
        }

        $this->info(sprintf(
            'Reminded %d admin(s) about %d unanswered message(s).',
            $admins->count(),
            $waiting->count()
        ));

        return 0;
    }
}
