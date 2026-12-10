<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

/*
 * The public site listens here for newly published exams. Only a signed-in
 * student may subscribe: guests have no account, and the admin and superadmin
 * roles have no business receiving the notice. The role is read from the
 * user's role relation, which is how the rest of the app decides who is a
 * student (see the IsStudent middleware).
 */
Broadcast::channel('notifications-channel', function ($user) {
    return $user->role !== null && $user->role->name === 'student';
});
