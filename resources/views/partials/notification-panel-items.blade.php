{{--
    The notices in the bell's panel, and nothing else.

    Rendered by the page and by the feed endpoint, so the panel a reader opens and
    the panel that refreshes under them are written by the same code and cannot
    drift apart. Every word here came out of the notice's own row, and the row
    belongs to the reader the endpoint signed in.
--}}
@if ($recent->isEmpty())
    <p class="notification-panel__empty">@lang('web.noNotifications')</p>
@else
    <ul class="notification-panel__list">
        @foreach ($recent as $notification)
            @php($data = $notification->data)
            <li class="notification-panel__item {{ $notification->read_at === null ? 'is-new' : '' }}">
                <a class="notification-panel__link" href="{{ \App\Support\NotificationFeed::openUrl($notification) }}">
                    <span class="notification-panel__icon notification-panel__icon--{{ $data['icon'] ?? 'message' }}">
                        <i class="fa {{ ['exam' => 'fa-clipboard', 'skill' => 'fa-list', 'category' => 'fa-folder-o', 'message' => 'fa-envelope', 'result' => 'fa-check', 'student' => 'fa-user', 'clock' => 'fa-clock'][$data['icon'] ?? 'message'] ?? 'fa-bell' }}" aria-hidden="true"></i>
                    </span>
                    <span class="notification-panel__text">
                        <span class="notification-panel__notice" dir="auto">{{ \App\Support\NotificationFeed::text($data['title'] ?? '') }}</span>
                        <span class="notification-panel__sentence" dir="auto">{{ \App\Support\NotificationFeed::text($data['body'] ?? '') }}</span>
                        <time class="notification-panel__time" datetime="{{ $notification->created_at->toIso8601String() }}">
                            {{ $notification->created_at->diffForHumans() }}
                        </time>
                    </span>
                </a>
            </li>
        @endforeach
    </ul>
@endif
