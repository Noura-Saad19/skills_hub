@extends('admin.layout')
@section('main')

    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0 text-dark">@lang('admin.message')</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{url('dashboard')}}">@lang('admin.home')</a></li>
                            <li class="breadcrumb-item active"><a href="{{url('dashboard/messages')}}">@lang('admin.messages')</a></li>
                            <li class="breadcrumb-item active">@lang('admin.showMessage')</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <div class="content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-10 offset-md-1 pb-3">
                        @include('admin.inc.messages')

                        {{-- who wrote, and what state the conversation is in --}}
                        <div class="card conv-card">
                            <div class="conv-card__head">
                                <span class="conv-avatar" aria-hidden="true">
                                    {{ mb_substr($messages->name, 0, 1) }}
                                </span>
                                <div class="conv-card__who">
                                    <span class="conv-card__name" dir="auto">{{ $messages->name }}</span>
                                    <a class="conv-card__email" href="mailto:{{ $messages->email }}" dir="auto">{{ $messages->email }}</a>
                                </div>
                                <div class="conv-card__meta">
                                    <span class="conv-card__date">
                                        <i class="far fa-clock" aria-hidden="true"></i>
                                        {{ $messages->created_at->translatedFormat('d M, Y · H:i') }}
                                    </span>
                                    @if($messages->isAnswered())
                                        <span class="conv-status conv-status--answered">
                                            <i class="fas fa-check" aria-hidden="true"></i> @lang('admin.replied')
                                        </span>
                                    @else
                                        <span class="conv-status conv-status--waiting">
                                            <i class="fas fa-hourglass-half" aria-hidden="true"></i> @lang('admin.awaitingReply')
                                        </span>
                                    @endif
                                </div>
                            </div>

                            @if($messages->subject)
                                <div class="conv-card__subject" dir="auto">
                                    <span class="conv-card__label">@lang('admin.subject')</span>
                                    {{ $messages->subject }}
                                </div>
                            @endif

                            <div class="conv-thread">
                                <div class="conv-row conv-row--them" data-thread-entry="message">
                                    <div class="conv-bubble conv-bubble--them">
                                        <span class="conv-bubble__who">@lang('admin.visitor')</span>
                                        <p class="conv-bubble__text" dir="auto">{{ $messages->body }}</p>
                                        <time class="conv-bubble__time">
                                            {{ $messages->created_at->translatedFormat('d M, H:i') }}
                                        </time>
                                    </div>
                                </div>

                                @foreach($messages->replies as $reply)
                                    <div class="conv-row conv-row--us" data-thread-entry="reply" data-reply-id="{{ $reply->id }}">
                                        <div class="conv-bubble conv-bubble--us">
                                            <span class="conv-bubble__who">
                                                {{ optional($reply->author)->name ?? __('admin.replyAuthorUnknown') }}
                                            </span>
                                            <p class="conv-bubble__text" dir="auto">{{ $reply->body }}</p>
                                            <time class="conv-bubble__time">
                                                {{ $reply->created_at->translatedFormat('d M, H:i') }}
                                            </time>
                                        </div>
                                    </div>
                                @endforeach

                                @if($messages->replies->isEmpty())
                                    <p class="conv-waiting">@lang('admin.noReplies')</p>
                                @endif
                            </div>
                        </div>

                        {{-- the answer, written where the conversation is read --}}
                        <div class="card conv-card">
                            <div class="card-header">
                                <h3 class="card-title">@lang('admin.sendResponse')</h3>
                            </div>
                            <form method="post" action="{{url("dashboard/messages/response/$messages->id")}}">
                                @csrf
                                <div class="card-body">
                                    <div class="form-group">
                                        <label for="reply-title">@lang('admin.title') <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input id="reply-title" class="form-control" type="text" name="title"
                                               value="{{ old('title', 'Re: ' . ($messages->subject ?: __('admin.message'))) }}" required>
                                    </div>
                                    <div class="form-group mb-2">
                                        <label for="reply-body">@lang('admin.body') <span class="text-danger" aria-hidden="true">*</span></label>
                                        <textarea id="reply-body" class="form-control" rows="5" name="body" required
                                                  placeholder="@lang('admin.writeReply')">{{ old('body') }}</textarea>
                                        <small class="form-text text-muted">@lang('admin.replyGoesToInbox')</small>
                                    </div>
                                </div>
                                <div class="card-footer d-flex justify-content-between">
                                    <a href="{{url('dashboard/messages')}}" class="btn btn-default" data-busy-block>@lang('admin.back')</a>
                                    <button type="submit" class="btn btn-success">
                                        <i class="fas fa-paper-plane mr-1" aria-hidden="true"></i> @lang('admin.sendResponse')
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection

@section('styles')
    <style>
        /* A contact message read as the conversation it is: who wrote at the top,
           the two sides as bubbles, and the answer written underneath. */
        .conv-card {
            border-radius: .5rem;
            overflow: hidden;
        }

        .conv-card__head {
            display: flex;
            align-items: center;
            gap: .9rem;
            flex-wrap: wrap;
            padding: 1rem 1.25rem;
            background: #FAFBFC;
            border-bottom: 1px solid #EEF1F5;
        }

        .conv-avatar {
            flex: 0 0 auto;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.6rem;
            height: 2.6rem;
            border-radius: 50%;
            background: #EEF3FB;
            color: #3F6FB5;
            font-size: 1.05rem;
            font-weight: 700;
            text-transform: uppercase;
        }

        .conv-card__who {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .conv-card__name {
            font-weight: 700;
            color: #2F3A46;
        }

        .conv-card__email {
            font-size: .85rem;
            color: #6C7887;
            word-break: break-all;
        }

        .conv-card__meta {
            margin-inline-start: auto;
            display: flex;
            align-items: center;
            gap: .75rem;
            flex-wrap: wrap;
        }

        .conv-card__date {
            font-size: .82rem;
            color: #798696;
        }

        .conv-status {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            padding: .2rem .65rem;
            border-radius: 999px;
            font-size: .76rem;
            font-weight: 700;
        }

        .conv-status--answered {
            background: #E7F5EC;
            color: #2E7D4F;
        }

        .conv-status--waiting {
            background: #FFF4E5;
            color: #9A6212;
        }

        .conv-card__subject {
            padding: .8rem 1.25rem;
            border-bottom: 1px solid #F2F4F7;
            color: #2F3A46;
            font-weight: 600;
        }

        .conv-card__label {
            display: block;
            margin-bottom: .15rem;
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: #98A2B0;
        }

        .conv-thread {
            padding: 1.25rem;
            background: #FFF;
        }

        .conv-row {
            display: flex;
            margin-bottom: .9rem;
        }

        .conv-row:last-child {
            margin-bottom: 0;
        }

        .conv-row--us {
            justify-content: flex-end;
        }

        .conv-bubble {
            max-width: min(36rem, 78%);
            padding: .75rem 1rem;
            border: 1px solid #E6E9EE;
            border-radius: .75rem;
            background: #F7F9FC;
        }

        .conv-bubble--them {
            border-start-start-radius: .2rem;
        }

        .conv-bubble--us {
            border-start-end-radius: .2rem;
            background: #FFF6EF;
            border-color: #F6DCC6;
        }

        .conv-bubble__who {
            display: block;
            margin-bottom: .25rem;
            font-size: .7rem;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: #798696;
        }

        .conv-bubble__text {
            margin: 0;
            color: #2F3A46;
            font-size: .92rem;
            line-height: 1.7;
            white-space: pre-line;
        }

        .conv-bubble__time {
            display: block;
            margin-top: .35rem;
            font-size: .7rem;
            color: #98A2B0;
        }

        .conv-waiting {
            margin: 0;
            color: #798696;
            font-size: .88rem;
        }

        @media (max-width: 575px) {
            .conv-bubble {
                max-width: 88%;
            }

            .conv-card__meta {
                margin-inline-start: 0;
            }
        }
    </style>
@endsection
