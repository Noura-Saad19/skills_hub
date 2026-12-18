<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Who a notice goes to.
 *
 * Two audiences, and both are read from the role relation rather than from a
 * flag: a student is told about the catalogue and about their own work, an admin
 * is told about the work waiting for them. Nobody is told about anybody else's.
 */
class NotificationAudience
{
    /**
     * Every student with a verified address: an unverified account cannot sit an
     * exam, so telling it that one was added would be a notice about something it
     * cannot do.
     *
     * @return Collection<int, User>
     */
    public static function students(): Collection
    {
        return User::query()
            ->whereHas('role', fn ($role) => $role->where('name', 'student'))
            ->whereNotNull('email_verified_at')
            ->get();
    }

    /**
     * The people who run the site: admin and superadmin alike.
     *
     * @return Collection<int, User>
     */
    public static function admins(): Collection
    {
        return User::query()
            ->whereHas('role', fn ($role) => $role->whereIn('name', ['admin', 'superadmin']))
            ->get();
    }

    /**
     * Write one notice to each reader, and push it to whoever is looking.
     *
     * A notice is written after the thing it describes has happened; nothing here
     * decides whether it happened.
     *
     * @param  Collection<int, User>|User|null  $readers
     */
    public static function send($readers, $notification): void
    {
        if ($readers === null) {
            return;
        }

        if ($readers instanceof User) {
            $readers = collect([$readers]);
        }

        if ($readers->isEmpty()) {
            return;
        }

        Notification::send($readers, $notification);
    }
}
