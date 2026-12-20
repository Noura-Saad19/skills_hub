<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| The reminder about an unanswered message.
|
| A clock, not an event: a message becomes worth chasing by growing old, and
| nothing happens at that moment to react to. Ten minutes is the demo host's own
| cadence, so it needs no schedule of its own; on a host that runs the scheduler
| every minute this is the only place the cadence is written.
|
| The command is idempotent — a message carries the moment it was reminded — so a
| run that finds nothing to say says nothing, and a run that overlaps another
| cannot say it twice.
*/
Schedule::command('skills-hub:notify-unanswered')->everyTenMinutes()->withoutOverlapping();
