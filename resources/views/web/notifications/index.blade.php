@extends('web.layout')

@section('title')
    @lang('web.notifications')
@endsection

@section('main')
    <div class="hero-area section">
        <div class="bg-image bg-parallax overlay"
             style="background-image:url({{asset('web/img/page-background.jpg')}})"></div>
        <div class="container">
            <div class="row">
                <div class="col-md-10 col-md-offset-1 text-center">
                    <ul class="hero-area-tree">
                        <li><a href="{{url('/')}}">{{ __('web.home') }}</a></li>
                        <li>{{ __('web.notifications') }}</li>
                    </ul>
                    <h1 class="white-text">{{ __('web.notifications') }}</h1>
                </div>
            </div>
        </div>
    </div>

    <div class="section">
        <div class="container">
            <div class="row">
                <div class="col-md-10 col-md-offset-1">
                    @if ($unread > 0)
                        <form method="post" action="{{ url('notifications/read-all') }}" class="notification-page__head">
                            @csrf
                            <span class="notification-page__count">{{ trans_choice('web.unreadNotifications', $unread, ['count' => $unread]) }}</span>
                            <button type="submit" class="main-button notification-page__read-all">@lang('web.markAllRead')</button>
                        </form>
                    @endif

                    @include('partials.notification-list')
                </div>
            </div>
        </div>
    </div>
@endsection

@section('styles')
    <style>
        .notification-page__head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 18px;
        }

        .notification-page__count {
            color: #374050;
            font-size: 15px;
        }

        .notification-page__read-all {
            padding: 8px 20px;
        }

        .notification-page__list {
            margin: 0;
            padding: 0;
            list-style: none;
            border: 1px solid #E6E9EE;
            border-radius: 8px;
            overflow: hidden;
            background: #FFF;
        }

        .notification-page__item {
            border-block-end: 1px solid #F2F4F7;
        }

        .notification-page__item:last-child {
            border-block-end: 0;
        }

        .notification-page__item.is-new {
            background: #FFF6EF;
            box-shadow: inset 3px 0 0 var(--brand);
        }

        [dir="rtl"] .notification-page__item.is-new {
            box-shadow: inset -3px 0 0 var(--brand);
        }

        .notification-page__link {
            display: flex;
            gap: 14px;
            padding: 16px 18px;
            color: inherit;
            text-decoration: none;
        }

        .notification-page__link:hover,
        .notification-page__link:focus-visible {
            background: #F7F9FC;
            color: inherit;
            text-decoration: none;
        }

        .notification-page__text {
            min-width: 0;
        }

        .notification-page__notice {
            display: block;
            color: #374050;
            font-size: 15px;
            font-weight: 600;
        }

        .notification-page__sentence {
            display: block;
            margin-top: 2px;
            color: #6C7887;
            font-size: 14px;
        }

        .notification-page__time {
            display: block;
            margin-top: 4px;
            color: #98A2B0;
            font-size: 12px;
        }

        .notification-page__empty {
            padding: 40px 16px;
            color: #6C7887;
            text-align: center;
            background: #FFF;
            border: 1px solid #E6E9EE;
            border-radius: 8px;
        }

        .notification-page__pager {
            margin-top: 20px;
            text-align: center;
        }
    </style>
@endsection
