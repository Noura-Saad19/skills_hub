<?php

namespace App\Http\Controllers\Concerns;

use App\Support\NotificationFeed;

/**
 * The notifications page of one area, and the two endpoints the bell talks to.
 *
 * The list, the marking and the opening are the same everywhere; the class using
 * this trait says where its readers come from and which page wraps them. Every
 * query starts from the signed-in reader's own relation, so a reader cannot ask
 * about anybody else's notices by changing a number in the address.
 */
trait ShowsNotifications
{
    /**
     * The page: every notice this reader has, newest first.
     */
    public function index()
    {
        $reader = $this->notificationReader();

        abort_if($reader === null, 403);

        $notifications = $reader->notifications()->latest()->paginate(20);

        // opening the page is not the same as reading each notice, so the count
        // stays until the reader says so
        return view($this->notificationsView(), [
            'notifications' => $notifications,
            'unread' => $reader->unreadNotifications()->count(),
        ]);
    }

    /**
     * What the bell asks for while it waits: the newest notices, the number
     * unopened, and the list rendered the way the page draws it.
     */
    public function feed()
    {
        $reader = $this->notificationReader();

        abort_if($reader === null, 401);

        return response()
            ->json(NotificationFeed::for($reader))
            ->header('Cache-Control', 'no-store, private');
    }

    /**
     * Mark every notice read, from the panel or from the page.
     */
    public function readAll()
    {
        $reader = $this->notificationReader();

        abort_if($reader === null, 403);

        $reader->unreadNotifications()->update(['read_at' => now()]);

        if (request()->expectsJson()) {
            return response()->json(NotificationFeed::for($reader->fresh()));
        }

        return back();
    }

    /**
     * Open one notice: it is marked read and the reader is sent where it points.
     *
     * The notice is looked up inside the reader's own relation, so an id that
     * belongs to somebody else answers 404 rather than opening it.
     */
    public function open(string $id)
    {
        $reader = $this->notificationReader();

        abort_if($reader === null, 403);

        $notification = $reader->notifications()->whereKey($id)->firstOrFail();

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        return redirect($notification->data['url'] ?? $this->notificationsRoute());
    }
}
