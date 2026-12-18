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
                        <article class="thread-card" data-message-id="{{ $message->id }}">
                            <header class="thread-card__head">
                                <div class="thread-card__heading">
                                    <h3 class="thread-card__title" dir="auto">
                                        {{ $message->subject ?: __('web.noSubject') }}
                                    </h3>
                                    <p class="thread-card__meta">
                                        <i class="fa fa-paper-plane-o" aria-hidden="true"></i>
                                        {{ $message->created_at->translatedFormat('d M, Y · H:i') }}
                                    </p>
                                </div>

                                @if($message->replies->isEmpty())
                                    <span class="thread-status thread-status--waiting">
                                        <i class="fa fa-clock-o" aria-hidden="true"></i> @lang('web.awaitingReply')
                                    </span>
                                @else
                                    <span class="thread-status thread-status--answered">
                                        <i class="fa fa-check" aria-hidden="true"></i> @lang('web.answered')
                                    </span>
                                @endif
                            </header>

                            <div class="thread-card__body">
                                {{-- what the student wrote --}}
                                <div class="bubble-row bubble-row--mine">
                                    <div class="bubble bubble--mine">
                                        <span class="bubble__who">@lang('web.you')</span>
                                        <p class="bubble__text" dir="auto">{{ $message->body }}</p>
                                        <time class="bubble__time">
                                            {{ $message->created_at->translatedFormat('d M, H:i') }}
                                        </time>
                                    </div>
                                    <span class="bubble__avatar bubble__avatar--mine" aria-hidden="true">
                                        {{ mb_substr(auth()->user()->name, 0, 1) }}
                                    </span>
                                </div>

                                {{-- the answers, oldest first --}}
                                @foreach($message->replies as $reply)
                                    <div class="bubble-row" data-reply-id="{{ $reply->id }}">
                                        <span class="bubble__avatar" aria-hidden="true">
                                            {{ mb_substr(\App\Support\Site::name(), 0, 1) }}
                                        </span>
                                        <div class="bubble bubble--support">
                                            <span class="bubble__who">@lang('web.supportTeam')</span>
                                            <p class="bubble__text" dir="auto">{{ $reply->body }}</p>
                                            <time class="bubble__time">
                                                {{ $reply->created_at->translatedFormat('d M, H:i') }}
                                            </time>
                                        </div>
                                    </div>
                                @endforeach

                                @if($message->replies->isEmpty())
                                    <p class="thread-waiting">@lang('web.noReplyYet')</p>
                                @endif
                            </div>

                            {{-- The shape of continuing the conversation in its own thread.
                                 It is not live yet: the box and the button are disabled
                                 and drawn as inactive, and the line under them says so, so
                                 nothing here invites a click it cannot answer. --}}
                            <footer class="thread-card__foot">
                                <form class="thread-reply" method="post" action="#" aria-disabled="true">
                                    <label class="sr-only" for="reply-body-{{ $message->id }}">@lang('web.writeReply')</label>
                                    <textarea class="thread-reply__box" id="reply-body-{{ $message->id }}" rows="1"
                                              placeholder="@lang('web.writeReply')" disabled></textarea>
                                    <button type="submit" class="main-button thread-reply__send" disabled>
                                        <i class="fa fa-paper-plane" aria-hidden="true"></i> @lang('web.sendReply')
                                    </button>
                                </form>
                                <p class="thread-reply__note">@lang('web.replyNotLiveYet')</p>
                            </footer>
                        </article>
                    @empty
                        <div class="thread-card thread-card--empty">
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
        /* One conversation, one card: the subject and its state at the top, the
           two sides of the conversation as bubbles, and the box that continues it
           at the bottom. */
        .thread-card {
            background: #FFF;
            border: 1px solid #E6E9EE;
            border-radius: 8px;
            margin-bottom: 26px;
            overflow: hidden;
            box-shadow: 0 1px 2px rgba(24, 34, 48, .04);
        }

        .thread-card__head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px 20px;
            flex-wrap: wrap;
            padding: 18px 22px;
            background: #FAFBFC;
            border-bottom: 1px solid #EEF1F5;
        }

        .thread-card__title {
            margin: 0 0 4px;
            font-size: 18px;
            color: #374050;
            line-height: 1.35;
        }

        .thread-card__meta {
            margin: 0;
            font-size: 13px;
            color: #798696;
        }

        .thread-card__meta .fa {
            margin-inline-end: 4px;
        }

        /* the state of the conversation, in one word */
        .thread-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .thread-status--answered {
            background: #EAF6EE;
            color: #2E7D4F;
        }

        .thread-status--waiting {
            background: #FFF4E5;
            color: #9A6212;
        }

        .thread-card__body {
            padding: 22px;
            background: #FFF;
        }

        /* one row of the conversation: the avatar at the edge, the bubble beside it */
        .bubble-row {
            display: flex;
            align-items: flex-end;
            gap: 10px;
            margin-bottom: 16px;
        }

        .bubble-row:last-child {
            margin-bottom: 0;
        }

        .bubble-row--mine {
            flex-direction: row-reverse;
        }

        .bubble__avatar {
            flex: 0 0 auto;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: #EEF3FB;
            color: #3F6FB5;
            font-size: 14px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .bubble__avatar--mine {
            background: #FFF1E6;
            color: #C25E12;
        }

        .bubble {
            max-width: min(560px, 82%);
            padding: 12px 16px;
            border-radius: 12px;
            border: 1px solid #E6E9EE;
            background: #FFF;
        }

        .bubble--support {
            border-start-start-radius: 4px;
            background: #F7F9FC;
        }

        .bubble--mine {
            border-start-end-radius: 4px;
            background: #FFF6EF;
            border-color: #F6DCC6;
        }

        .bubble__who {
            display: block;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: #798696;
            margin-bottom: 5px;
        }

        .bubble__text {
            margin: 0;
            color: #374050;
            font-size: 15px;
            line-height: 1.7;
            white-space: pre-line;
        }

        .bubble__time {
            display: block;
            margin-top: 6px;
            font-size: 11px;
            color: #98A2B0;
        }

        .thread-waiting {
            margin: 0;
            padding-inline-start: 44px;
            color: #798696;
            font-size: 14px;
        }

        .thread-card__foot {
            padding: 14px 22px 18px;
            border-top: 1px solid #EEF1F5;
            background: #FAFBFC;
        }

        .thread-reply {
            display: flex;
            align-items: flex-end;
            gap: 10px;
        }

        .thread-reply__box {
            flex: 1 1 auto;
            min-height: 46px;
            max-height: 160px;
            padding: 12px 14px;
            border: 1px solid #E6E9EE;
            border-radius: 8px;
            background: #FFF;
            font-size: 15px;
            line-height: 1.5;
            color: #374050;
            resize: vertical;
        }

        .thread-reply__box:focus {
            outline: none;
            border-color: var(--brand);
            box-shadow: 0 0 0 3px rgba(255, 103, 0, .12);
        }

        .thread-reply__send {
            flex: 0 0 auto;
            height: 46px;
            padding: 0 22px;
        }

        /* the reply box is a shape, not a control: nothing in it looks pressable */
        .thread-reply__box[disabled] {
            background: #F7F8FA;
            color: #98A2B0;
            border-color: #EDF0F4;
            cursor: not-allowed;
            resize: none;
        }

        .thread-reply__send[disabled],
        .thread-reply__send[disabled]:hover,
        .thread-reply__send[disabled]:focus {
            background: #E9EDF2;
            color: #98A2B0;
            cursor: not-allowed;
            box-shadow: none;
        }

        .thread-reply__note {
            margin: 10px 0 0;
            color: #98A2B0;
            font-size: 13px;
        }

        .thread-card--empty {
            padding: 44px 22px;
            text-align: center;
        }

        .thread-card--empty p {
            color: #374050;
            margin-bottom: 18px;
        }

        @media (max-width: 600px) {
            .bubble {
                max-width: 86%;
            }

            .thread-card__body,
            .thread-card__head {
                padding: 16px;
            }

            .thread-reply {
                flex-wrap: wrap;
            }

            .thread-reply__send {
                width: 100%;
            }
        }
    </style>
@endsection
