<?php

/*
|--------------------------------------------------------------------------
| Reminders
|--------------------------------------------------------------------------
|
| How long the site waits before it says that a message is still unanswered.
|
| The reminder is a clock rather than an event: nothing happens at the moment a
| message becomes worth chasing, so a scheduled command is what looks. A day is
| the default because a contact message is not urgent the way a chat is, and a
| reminder that arrives an hour after a message would train an admin to ignore
| it. The demo's own content is replaced every ten minutes, so the value there
| is a local one: a message on the demo never grows old enough to be reminded
| about, and the reminder is exercised by a test or by seeding an old message.
|
*/

return [

    // hours a message may sit without an answer before the admins are told once
    'unanswered_hours' => (int) env('REMINDER_UNANSWERED_HOURS', 24),

];
