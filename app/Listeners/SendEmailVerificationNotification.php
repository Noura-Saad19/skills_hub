<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification as Listener;
use Throwable;

/**
 * The account is created before this listener runs, so a mail server that is down
 * or not configured must not turn a successful signup into a 500 with the account
 * already in the database and the person neither logged in nor able to retry.
 * The failure is reported to the log and the signup finishes; the verification
 * screen offers to send the mail again.
 */
class SendEmailVerificationNotification extends Listener
{
    /**
     * @param  \Illuminate\Auth\Events\Registered  $event
     * @return void
     */
    public function handle(Registered $event)
    {
        try {
            parent::handle($event);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
