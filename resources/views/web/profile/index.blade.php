@extends('web.layout')

@section('title')
    {{__('web.profile')}}
@endsection

@section('styles')
    <style>
        /*
         * The results table, built from the theme's own tokens so it sits in the
         * page instead of looking like a bare Bootstrap table:
         *   border grey  #EBEBEB   (style.css: -- grey, .course-details, .blog-share)
         *   headings     #374050   (style.css: h1-h6)
         *   body text    #798696   (style.css: body)
         *   primary      #FF6700   (style.css: .main-button, .category-widget dot)
         *   4px radius             (style.css: .course-img, #contact-map)
         */
        .profile-section {
            padding-top: 60px;
            padding-bottom: 60px;
        }

        .profile-card {
            background: #FFF;
            border: 1px solid #EBEBEB;
            border-radius: 4px;
            overflow: hidden;
        }

        .profile-table-wrap {
            overflow-x: auto;
        }

        .profile-table {
            width: 100%;
            margin: 0;
            border-collapse: collapse;
        }

        .profile-table th {
            padding: 14px 24px;
            background: #F7F8FA;
            border-bottom: 1px solid #EBEBEB;
            color: #374050;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            text-align: start;
            white-space: nowrap;
        }

        .profile-table td {
            padding: 18px 24px;
            border-bottom: 1px solid #EBEBEB;
            color: #374050;
            font-size: 15px;
            text-align: start;
            vertical-align: middle;
        }

        .profile-table tbody tr:last-child td {
            border-bottom: 0;
        }

        .profile-table tbody tr:hover {
            background: #FBFCFD;
        }

        /* widths live on the header row, so the stacked mobile rows are not
           squeezed to a share of the screen */
        .profile-table th.cell-exam {
            width: 30%;
        }

        .profile-table th.cell-score,
        .profile-table th.cell-time {
            width: 12%;
        }

        .profile-table th.cell-verdict {
            width: 14%;
        }

        .profile-table th.cell-date {
            width: 16%;
        }

        .profile-table th.cell-action {
            width: 16%;
        }

        /* the value colours belong to the data cells only, so the header row
           stays one colour across all four columns */
        .profile-table td.cell-score {
            color: #FF6700;
            font-weight: 700;
        }

        .profile-table td.cell-date {
            color: #798696;
        }

        /* pass or fail, the same two colours the result page uses */
        .profile-table .verdict {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            color: #FFF;
            white-space: nowrap;
        }

        .profile-table .verdict-passed {
            background: #2E7D32;
        }

        .profile-table .verdict-failed {
            background: #C62828;
        }

        .profile-table .cell-empty {
            color: #A7B0BC;
            font-weight: 400;
        }

        /* the tokens card: the same frame as the results card, with room for a
           sentence and one button */
        .token-card {
            margin-top: 24px;
            padding: 24px;
        }

        .token-card__title {
            margin: 0 0 8px;
            color: #374050;
            font-size: 17px;
            font-weight: 700;
        }

        .token-card__hint {
            margin: 0 0 16px;
            color: #798696;
            font-size: 15px;
            line-height: 1.6;
        }

        .token-card__count {
            color: #374050;
            font-weight: 700;
         }

        /* the password card: the tokens card's frame, with a stacked form */
        .password-card {
            margin-top: 24px;
            padding: 24px;
        }

        .password-card .form-group {
            margin-bottom: 16px;
        }

        .password-card label {
            color: #374050;
            font-size: 14px;
            font-weight: 600;
        }
        /* the way into a finished attempt, in the theme's primary colour */
        .profile-table .result-link {
            display: inline-block;
            padding: 6px 14px;
            border: 1px solid #FF6700;
            border-radius: 4px;
            color: #FF6700;
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
        }

        .profile-table .result-link:hover,
        .profile-table .result-link:focus {
            background: #FF6700;
            color: #FFF;
            text-decoration: none;
        }

        /* empty state: one centred block in the card, never a stray line in a cell */
        .table-empty {
            padding: 48px 15px !important;
            text-align: center !important;
            color: #798696;
            border-bottom: 0 !important;
        }

        /* on a phone four columns do not fit: each row becomes a small block,
           the exam name on its own line and the values under it */
        @media (max-width: 767px) {
            .profile-section {
                padding-top: 40px;
                padding-bottom: 40px;
            }

            .profile-table thead {
                display: none;
            }

            .profile-table,
            .profile-table tbody,
            .profile-table tr,
            .profile-table td {
                display: block;
                width: auto;
            }

            .profile-table tr {
                padding: 14px 16px;
                border-bottom: 1px solid #EBEBEB;
            }

            .profile-table tbody tr:last-child {
                border-bottom: 0;
            }

            .profile-table td {
                padding: 3px 0;
                border: 0;
                font-size: 14px;
            }

            .profile-table td.cell-exam {
                margin-bottom: 6px;
                font-size: 15px;
                font-weight: 600;
            }

            .profile-table td.cell-action {
                margin-top: 8px;
            }

            .profile-table td[data-label]:before {
                content: attr(data-label) ": ";
                color: #798696;
                font-weight: 400;
            }

            .profile-table .table-empty {
                padding: 28px 0 !important;
            }
        }
    </style>
@endsection

@section('main')

    <!-- Hero-area -->
    <div class="hero-area section">

        <!-- Backgound Image -->
        <div class="bg-image bg-parallax overlay"
             style="background-image:url({{asset('web/img/page-background.jpg')}})"></div>
        <!-- /Backgound Image -->

        <div class="container">
            <div class="row">
                <div class="col-md-10 col-md-offset-1 text-center">
                    <ul class="hero-area-tree">
                        <li><a href="{{url('/')}}">{{__('web.home')}}</a></li>
                        <li>{{__('web.profile')}}</li>
                    </ul>
                    <h1 class="white-text">{{__('web.profile')}}</h1>

                </div>
            </div>
        </div>

    </div>
    <!-- /Hero-area -->

    <!-- Profile -->
    <div id="profile" class="section profile-section">

        <!-- container -->
        <div class="container">

            {{-- the revoke button answers here: a flash set by the controller had
                 nowhere to show on this page before --}}
            <div class="row">
                <div class="col-md-10 col-md-offset-1">
                    @include('web.inc.messages')
                </div>
            </div>

            <!-- row -->
            <div class="row">
                <div class="col-md-10 col-md-offset-1">

                    <div class="profile-card">
                        <div class="profile-table-wrap">
                            <table class="profile-table">
                                <thead>
                                <tr>
                                    <th class="cell-exam">{{__('web.exam')}}</th>
                                    <th class="cell-score">{{__('web.score')}}</th>
                                    <th class="cell-verdict">{{__('web.verdict')}}</th>
                                    <th class="cell-time">{{__('web.timeMins')}}</th>
                                    <th class="cell-date">{{__('web.date')}}</th>
                                    <th class="cell-action">{{__('web.resultLink')}}</th>
                                </tr>
                                </thead>

                                <tbody>
                                @forelse(Auth::user()->exams as $exam)
                                    <tr>
                                        <td class="cell-exam" dir="auto">{{$exam->name()}}</td>
                                        <td class="cell-score" data-label="{{__('web.score')}}">
                                            @if($exam->pivot->score === null)
                                                <span class="cell-empty">-</span>
                                            @else
                                                    {{rtrim(rtrim(number_format((float) $exam->pivot->score, 2, '.', ''), '0'), '.')}}%
                                            @endif
                                        </td>
                                        <td class="cell-verdict" data-label="{{__('web.verdict')}}">
                                            @if($exam->pivot->status === 'closed' && $exam->pivot->score !== null)
                                                @if((float) $exam->pivot->score >= (int) $exam->passing_score)
                                                    <span class="verdict verdict-passed">{{__('web.resultPassed')}}</span>
                                                @else
                                                        <span class="verdict verdict-failed">{{__('web.resultFailed')}}</span>
                                                @endif
                                            @else
                                                    <span class="cell-empty">-</span>
                                            @endif
                                        </td>
                                        <td class="cell-time" data-label="{{__('web.timeMins')}}">
                                            @php($attemptSeconds = \App\Support\Duration::fromAttempt($exam->pivot->time_secs ?? null, $exam->pivot->time_mins))
                                            @if($attemptSeconds === null)
                                                <span class="cell-empty">-</span>
                                            @else
                                                <span dir="ltr">{{ \App\Support\Duration::clock($attemptSeconds) }}</span>
                                            @endif
                                        </td>
                                        <td class="cell-date" dir="auto" data-label="{{__('web.date')}}">
                                            @if($exam->pivot->created_at)
                                                {{ \Carbon\Carbon::parse($exam->pivot->created_at)->locale(app()->getLocale())->translatedFormat('d M, Y') }}
                                            @else
                                                    <span class="cell-empty">-</span>
                                            @endif
                                        </td>
                                        <td class="cell-action">
                                            @if($exam->pivot->status === 'closed' && $exam->pivot->score !== null)
                                                <a class="result-link" href="{{url('exams/result/'.$exam->id)}}">{{__('web.resultLink')}}</a>
                                            @else
                                                    <span class="cell-empty">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="table-empty">{{__('web.noExams')}}</td>
                                    </tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- the student's own contact messages and the admin answers,
                         kept in the site so the conversation is not only in a
                         mailbox --}}
                    <div class="profile-card token-card">
                        <h3 class="token-card__title">{{__('web.myMessages')}}</h3>
                        <p class="token-card__hint">{{__('web.myMessagesHint')}}</p>
                        <a class="main-button" href="{{url('profile/messages')}}">{{__('web.myMessagesOpen')}}</a>
                    </div>

                    @if(config('demo.enabled'))
                        {{-- one visitor changing the password of the shared account
                             would lock every other visitor out of the student demo,
                             so the two account controls are off here. The reset
                             command restores the demo passwords either way. --}}
                        <div class="profile-card token-card">
                            <h3 class="token-card__title">{{__('web.demoAccountTitle')}}</h3>
                            <p class="token-card__hint">{{__('web.demoAccountNote')}}</p>
                        </div>
                    @else
                        {{-- every API token this account holds, cut off at once: a
                             token is a password that never changes, so the way out
                             cannot depend on the device that holds it --}}
                        <div class="profile-card token-card">
                            <h3 class="token-card__title">{{__('web.apiTokens')}}</h3>
                            <p class="token-card__hint">
                                <span class="token-card__count">{{ trans_choice('web.apiTokensCount', $tokenCount, ['count' => $tokenCount]) }}</span>
                                {{__('web.apiTokensHint')}}
                            </p>
                            <form method="post" action="{{url('profile/tokens/revoke')}}"
                                  onsubmit="return confirm(@json(__('web.apiTokensConfirm')))">
                                @csrf
                                <button type="submit" class="main-button">{{__('web.apiTokensRevoke')}}</button>
                            </form>
                        </div>

                        {{-- a student changes their own password here, the way an admin
                             does from the dashboard profile: current password first,
                             then the new one twice --}}
                        <div class="profile-card password-card">
                            <h3 class="token-card__title">{{__('web.changePassword')}}</h3>
                            <p class="token-card__hint">{{__('web.passwordHint')}}</p>
                            <form method="post" action="{{url('profile/update-password')}}">
                                @csrf
                                <div class="form-group">
                                    <label for="current_password">{{__('web.currentPassword')}} <span class="text-danger" aria-hidden="true">*</span></label>
                                    <input class="form-control" type="password" id="current_password"
                                           name="current_password" autocomplete="current-password" required>
                                </div>
                                <div class="form-group">
                                    <label for="new_password">{{__('web.newPassword')}} <span class="text-danger" aria-hidden="true">*</span></label>
                                    <input class="form-control" type="password" id="new_password"
                                           name="password" autocomplete="new-password" required>
                                </div>
                                <div class="form-group">
                                    <label for="confirm_password">{{__('web.confirmNewPassword')}} <span class="text-danger" aria-hidden="true">*</span></label>
                                    <input class="form-control" type="password" id="confirm_password"
                                           name="password_confirmation" autocomplete="new-password" required>
                                </div>
                                <button type="submit" class="main-button">{{__('web.changePassword')}}</button>
                            </form>
                        </div>
                    @endif

                </div>
            </div>
            <!-- /row -->
        </div>
        <!-- /container -->

    </div>
    <!-- /Profile -->
@endsection
