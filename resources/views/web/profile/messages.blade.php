@extends('web.layout')

@section('title')
    @lang('web.myMessages')
@endsection

@section('main')
    <!-- Hero-area -->
    <div class="hero-area section">
        <div class="bg-image bg-parallax overlay"
             style="background-image:url({{asset('web/img/page-background.jpg')}})"></div>
        <div class="container">
            <div class="row">
                <div class="col-md-10 col-md-offset-1 text-center">
                    <ul class="hero-area-tree">
                        <li><a href="{{url('/')}}">{{ __('web.home') }}</a></li>
                        <li><a href="{{url('profile')}}">{{ __('web.profile') }}</a></li>
                        <li>{{ __('web.myMessages') }}</li>
                    </ul>
                    <h1 class="white-text">{{ __('web.myMessages') }}</h1>
                </div>
            </div>
        </div>
    </div>
    <!-- /Hero-area -->

    <div class="section">
        <div class="container">
            <div class="row">
                <div class="col-md-10 col-md-offset-1">
                    @include('web.inc.messages')

                    @forelse($messages as $message)
                        <div class="message-card" data-message-id="{{ $message->id }}">
                            <div class="message-card__head">
                                <h3 class="message-card__title" dir="auto">
                                    {{ $message->subject ?: __('web.noSubject') }}
                                </h3>
                                <span class="message-card__date">
                                    {{ $message->created_at->translatedFormat('d M, Y H:i') }}
                                </span>
                            </div>
                            <div class="message-card__thread">
                                <div class="thread-entry thread-entry--mine">
                                    <span class="thread-entry__who">@lang('web.youWrote')</span>
                                    <p class="thread-entry__body" dir="auto">{{ $message->body }}</p>
                                </div>

                                @foreach($message->replies as $reply)
                                    <div class="thread-entry thread-entry--support" data-reply-id="{{ $reply->id }}">
                                        <span class="thread-entry__who">@lang('web.supportReply')</span>
                                        <p class="thread-entry__body" dir="auto">{{ $reply->body }}</p>
                                        <span class="thread-entry__date">
                                            {{ $reply->created_at->translatedFormat('d M, Y H:i') }}
                                        </span>
                                    </div>
                                @endforeach

                                @if($message->replies->isEmpty())
                                    <p class="thread-waiting">@lang('web.noReplyYet')</p>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="message-card message-card--empty">
                            <p>@lang('web.noMyMessages')</p>
                            <a class="main-button icon-button" href="{{url('contact')}}">{{ __('web.contactBtn') }}</a>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection

@section('styles')
    <style>
        .message-card {
            background: #FFF;
            border: 1px solid #EBEBEB;
            border-radius: 4px;
            margin-bottom: 24px;
            overflow: hidden;
        }

        .message-card__head {
            display: flex;
            flex-wrap: wrap;
            gap: 8px 16px;
            align-items: baseline;
            justify-content: space-between;
            padding: 18px 24px;
            background: #F7F8FA;
            border-bottom: 1px solid #EBEBEB;
        }

        .message-card__title {
            margin: 0;
            font-size: 18px;
            color: #374050;
        }

        .message-card__date {
            font-size: 13px;
            color: #798696;
        }

        .message-card__thread {
            padding: 20px 24px;
        }

        .thread-entry {
            border-radius: 4px;
            padding: 14px 16px;
            margin-bottom: 14px;
            border: 1px solid #EBEBEB;
        }

        .thread-entry--mine {
            background: #FFF;
        }

        .thread-entry--support {
            background: #F4F8FF;
            border-color: #D6E4FA;
        }

        .thread-entry__who {
            display: block;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: #798696;
            margin-bottom: 6px;
        }

        .thread-entry__body {
            margin: 0;
            color: #374050;
            font-size: 15px;
            line-height: 1.7;
            white-space: pre-line;
        }

        .thread-entry__date {
            display: block;
            margin-top: 8px;
            font-size: 12px;
            color: #798696;
        }

        .thread-waiting {
            margin: 0;
            color: #798696;
            font-size: 14px;
        }

        .message-card--empty {
            padding: 40px 24px;
            text-align: center;
        }

        .message-card--empty p {
            color: #374050;
            margin-bottom: 18px;
        }
    </style>
@endsection
