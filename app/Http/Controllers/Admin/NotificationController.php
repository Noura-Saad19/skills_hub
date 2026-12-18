<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ShowsNotifications;
use App\Http\Controllers\Controller;

/**
 * The dashboard's notifications page and the endpoints its bell asks for.
 */
class NotificationController extends Controller
{
    use ShowsNotifications;

    protected function notificationReader()
    {
        return auth()->user();
    }

    protected function notificationsView(): string
    {
        return 'admin.notifications.index';
    }

    protected function notificationsRoute(): string
    {
        return url('dashboard/notifications');
    }
}
