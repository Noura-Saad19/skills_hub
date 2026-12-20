{{--
    The bell, for both headers.

    It carries the number of notices this reader has not opened yet, read from the
    reader's own relation, so the count is theirs alone. The number is what makes
    a notice hard to miss: a bell with no badge is easy to stop seeing.

    Clicking it opens the newest notices in a panel rather than leaving the page
    (public/js/notification-menu.js). The bell is still an ordinary link to the
    reader's notifications page, so without the script it goes there, and the
    panel's last line goes there too.

    $variant  'web' or 'admin': which area's page and endpoints it talks to
--}}
@php
    $variant = $variant ?? 'web';
    $reader = auth()->user();
    $base = $variant === 'admin' ? 'dashboard/notifications' : 'notifications';
    // The public header renders this twice: once inside the menu, once beside the
    // menu button for a phone. Two copies means two panels, so the id has to be
    // unique per copy rather than per area.
    $panelId = 'notification-panel-'.$variant.'-'.substr(md5(uniqid('', true)), 0, 6);
@endphp

@if ($reader)
    @php
        $unread = $reader->unreadNotifications()->count();
        $recent = $reader->notifications()->latest()->limit(\App\Support\NotificationFeed::PANEL_SIZE)->get();
        $label = __('web.notifications').($unread > 0 ? ' ('.$unread.')' : '');

        // The real-time layer is optional: without the four Pusher values the
        // panel still refreshes itself while it is open, and nothing else changes.
        $pusher = config('broadcasting.default') === 'pusher'
            && config('broadcasting.connections.pusher.key');
    @endphp

    <div class="notification-menu" data-notification-menu>
        <a class="notification-bell" href="{{ url($base) }}"
           data-notification-toggle aria-expanded="false" aria-controls="{{ $panelId }}"
           title="{{ $label }}" aria-label="{{ $label }}">
            <i class="fa fa-bell" aria-hidden="true"></i>
            {{-- The count exists only when there is one. A hidden span is drawn
                 by any rule that gives it a box, and a reader whose browser still
                 held an older stylesheet saw an empty orange stub beside the bell;
                 an element that is not there cannot be drawn, by this stylesheet
                 or any other. The script adds it back when a notice arrives and
                 removes it when the last one is read. --}}
            @if ($unread > 0)
                <span class="notification-bell__count" data-notification-count>{{ $unread > 9 ? '9+' : $unread }}</span>
            @endif
        </a>

        {{-- the variant rides on the panel itself, not on the menu: the panel
             is moved into the body the first time it opens, so a class on an
             ancestor would stop reaching these links --}}
        <div class="notification-panel notification-panel--{{ $variant }}" id="{{ $panelId }}" data-notification-panel hidden
             data-notification-feed="{{ url($base.'/feed') }}"
             data-notification-read-all="{{ url($base.'/read-all') }}"
             data-notification-interval="60000"
             @if ($pusher)
                 data-notification-push-key="{{ config('broadcasting.connections.pusher.key') }}"
                 data-notification-push-cluster="{{ config('broadcasting.connections.pusher.options.cluster') ?: 'eu' }}"
                 data-notification-push-channel="private-App.Models.User.{{ $reader->id }}"
             @endif>
            <div class="notification-panel__head">
                <span class="notification-panel__title">@lang('web.notifications')</span>
                <form method="post" action="{{ url($base.'/read-all') }}" data-notification-read-all-form>
                    @csrf
                    <button type="submit" class="notification-panel__read-all" @if ($unread === 0) hidden @endif>
                        @lang('web.markAllRead')
                    </button>
                </form>
            </div>

            <div class="notification-panel__body" data-notification-body>
                @include('partials.notification-panel-items', ['recent' => $recent])
            </div>

            <a class="notification-panel__all" href="{{ url($base) }}">@lang('web.showAllNotifications')</a>
        </div>
    </div>
@endif
