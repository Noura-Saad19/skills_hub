{{--
    Every notice this reader has, as a page rather than a panel.

    The same rows the panel draws, with the whole list behind them: a notice keeps
    its link, its icon, its two lines and the moment it was written, and an
    unopened one is marked at its edge.
--}}
@if ($notifications->isEmpty())
    <p class="notification-page__empty">@lang('web.noNotifications')</p>
@else
    <ul class="notification-page__list">
        @foreach ($notifications as $notification)
            @php($data = $notification->data)
            <li class="notification-page__item {{ $notification->read_at === null ? 'is-new' : '' }}">
                <a class="notification-page__link" href="{{ \App\Support\NotificationFeed::openUrl($notification) }}">
                    <span class="notification-panel__icon notification-panel__icon--{{ $data['icon'] ?? 'message' }}">
                        <i class="fa {{ ['exam' => 'fa-clipboard', 'skill' => 'fa-list', 'category' => 'fa-folder-o', 'message' => 'fa-envelope', 'result' => 'fa-check', 'student' => 'fa-user', 'clock' => 'fa-clock'][$data['icon'] ?? 'message'] ?? 'fa-bell' }}" aria-hidden="true"></i>
                    </span>
                    <span class="notification-page__text">
                        <span class="notification-page__notice" dir="auto">{{ \App\Support\NotificationFeed::text($data['title'] ?? '') }}</span>
                        <span class="notification-page__sentence" dir="auto">{{ \App\Support\NotificationFeed::text($data['body'] ?? '') }}</span>
                        <time class="notification-page__time">{{ $notification->created_at->translatedFormat('d M, Y · H:i') }}</time>
                    </span>
                </a>
            </li>
        @endforeach
    </ul>

    <div class="notification-page__pager">{{ $notifications->links() }}</div>
@endif
