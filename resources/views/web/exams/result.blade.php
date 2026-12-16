@extends('web.layout')

@section('title')
    {{__('web.resultTitle')}}
@endsection

@section('styles')
    <style>
        /*
         * Colours and spacing follow the theme's own tokens:
         *   headings #374050, body #798696, border #EBEBEB, primary #FF6700,
         *   4px radius (style.css: .course-img, #contact-map, .course-details).
         * The question review reuses Bootstrap's panel markup, the same one the
         * questions page uses, so a reviewed question looks like the question
         * the student answered.
         */
        .result-box {
            text-align: center;
        }

        .result-exam {
            margin-bottom: 0;
            color: #374050;
        }

        .result-stats {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            margin: 30px 0 10px;
        }

        .result-stat {
            min-width: 130px;
            margin: 0 8px 16px;
            padding: 18px 10px;
            border: 1px solid #EBEBEB;
            border-radius: 4px;
            background: #FFF;
        }

        .result-value {
            display: block;
            font-size: 28px;
            font-weight: 700;
            color: #374050;
        }

        .result-label {
            display: block;
            margin-top: 6px;
            font-size: 13px;
            color: #798696;
        }

        .result-stat.result-score .result-value {
            color: #FF6700;
        }

        .result-stat.result-ok .result-value {
            color: #2E7D32;
        }

        .result-stat.result-bad .result-value {
            color: #C62828;
        }

        /* a card that holds one sentence instead of a number and a label */
        .result-stat-sentence {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .result-value-sentence {
            font-size: 19px;
            line-height: 1.5;
        }

        .result-verdict {
            display: inline-block;
            margin-top: 18px;
            padding: 6px 22px;
            border-radius: 20px;
            font-size: 15px;
            font-weight: 700;
            color: #FFF;
        }

        .result-verdict-passed {
            background: #2E7D32;
        }

        .result-verdict-failed {
            background: #C62828;
        }

        /* an attempt that ended on the clock: one line, in the same note tone the
           exam page uses for its own remark about the demo */
        .result-time-up {
            max-width: 620px;
            margin: 18px auto 0;
            padding: 12px 16px;
            border-inline-start: 3px solid #FF6700;
            background: #FFF7F0;
            border-radius: 4px;
            color: #374050;
            font-size: 15px;
            line-height: 1.6;
        }

        .result-pass-mark {
            margin-top: 10px;
            font-size: 14px;
            color: #798696;
        }

        .result-actions {
            margin-top: 12px;
        }

        .result-actions .main-button {
            margin: 6px;
        }

        /* --- question review --- */
        .review-block {
            margin-top: 50px;
            text-align: start;
        }

        .review-block .review-title {
            margin-bottom: 24px;
        }

        .review-item {
            border-color: #EBEBEB;
            border-radius: 4px;
        }

        .review-item .panel-heading {
            background: #F7F8FA;
            border-color: #EBEBEB;
        }

        .review-item .panel-title {
            font-size: 16px;
            color: #374050;
        }

        .review-answers {
            margin: 0;
            font-size: 15px;
            color: #374050;
        }

        .review-note {
            margin: -12px 0 24px;
            font-size: 14px;
            color: #798696;
        }

        .review-answers-label {
            font-weight: 700;
            color: #798696;
            margin-inline-end: 6px;
        }

        .review-skipped {
            color: #A7B0BC;
            font-weight: 700;
        }

        /* right or wrong belongs to the question, so it sits in its heading */
        .review-verdict {
            display: inline-block;
            margin-inline-start: 10px;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            color: #FFF;
            vertical-align: middle;
            white-space: nowrap;
        }

        .review-verdict-right {
            background: #2E7D32;
        }

        .review-verdict-wrong {
            background: #C62828;
        }

        .review-verdict-skipped {
            background: #A7B0BC;
        }

        @media (max-width: 767px) {
            .result-stat {
                min-width: 110px;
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
                        <li><a href="{{url("exams/show/{$exam->id}")}}" dir="auto">{{$exam->name()}}</a></li>
                        <li>{{__('web.resultTitle')}}</li>
                    </ul>
                    <h1 class="white-text">{{__('web.resultTitle')}}</h1>

                </div>
            </div>
        </div>

    </div>
    <!-- /Hero-area -->

    <!-- Result -->
    <div id="result" class="section">

        <!-- container -->
        <div class="container">
            <!-- row -->
            <div class="row">
                <div class="col-md-10 col-md-offset-1">

                    @if (session('exam_notice'))
                        <div class="alert alert-info" role="status">{{ session('exam_notice') }}</div>
                    @endif

                    <div class="result-box">

                        <h3 class="result-exam" dir="auto">{{$exam->name()}}</h3>

                        {{-- pass or fail against this exam's own passing mark --}}
                        <div class="result-verdict result-verdict-{{$result['passed'] ? 'passed' : 'failed'}}">
                            {{$result['passed'] ? __('web.resultPassed') : __('web.resultFailed')}}
                        </div>
                        <p class="result-pass-mark">
                            {{__('web.passingScore')}}: <span dir="ltr">{{$result['passing_score']}}%</span>
                        </p>

                        @if($result['time_up'])
                            {{-- the score is real: the answers were saved as they were
                                 picked and graded when the clock stopped --}}
                            <p class="result-time-up">{{__('web.resultTimeUp')}}</p>
                        @endif

                        <div class="result-stats">

                            <div class="result-stat result-score">
                                <span class="result-value" dir="ltr">{{rtrim(rtrim(number_format($result['score'], 2, '.', ''), '0'), '.')}}%</span>
                                <span class="result-label">{{__('web.score')}}</span>
                            </div>

                            @if($result['correct'] !== null)
                                <div class="result-stat result-ok">
                                    <span class="result-value" dir="ltr">{{$result['correct']}} / {{$result['total']}}</span>
                                    <span class="result-label">{{trans_choice('web.correct', $result['correct'])}}</span>
                                </div>

                                <div class="result-stat result-bad">
                                    <span class="result-value">{{$result['wrong']}}</span>
                                    <span class="result-label">{{trans_choice('web.wrong', $result['wrong'])}}</span>
                                </div>

                                @if($result['unanswered'] > 0)
                                    <div class="result-stat">
                                        <span class="result-value">{{$result['unanswered']}}</span>
                                        <span class="result-label">{{trans_choice('web.unanswered', $result['unanswered'])}}</span>
                                    </div>
                                @endif
                            @endif

                            {{-- the clock and the attempt read as sentences: the numbers
                                 are said the way a person says them, not as a fraction
                                 with a label under it --}}
                            <div class="result-stat result-stat-sentence">
                                <span class="result-value result-value-sentence">{{__('web.timeValue', [
                                    'used' => \App\Support\Duration::clock(\App\Support\Duration::fromAttempt($result['time_secs'], $result['time_mins'])),
                                    'allowed' => \App\Support\Duration::clock((int) $exam->duration_mins * 60),
                                ])}}</span>
                            </div>

                            <div class="result-stat result-stat-sentence">
                                <span class="result-value result-value-sentence">{{__('web.attemptValue', ['used' => $result['attempt'], 'allowed' => $result['attempts_allowed']])}}</span>
                            </div>

                        </div>

                        <div class="result-actions">
                            <a href="{{url('profile')}}" class="main-button">{{__('web.backToProfile')}}</a>
                            <a href="{{url("skills/show/{$exam->skill_id}")}}" class="main-button">{{__('web.backToExams')}}</a>
                        </div>

                    </div>

                    {{-- the review is the one kept with the attempt, so it is here on
                         every visit. The right option reaches the page only when no
                         attempt is left: a page that carries the key can be shown to
                         whoever sits the exam next --}}
                    @if($review !== null)
                        <div class="review-block">

                            <h3 class="review-title">{{__('web.reviewTitle')}}</h3>

                            @if($result['attempts_left'] > 0)
                                <p class="review-note">{{__('web.keyAfterLastAttempt')}}</p>
                            @endif

                            @foreach($review as $index => $item)
                                @php
                                    $verdict = $item['chosen'] === null ? 'skipped' : ($item['correct'] ? 'right' : 'wrong');
                                @endphp
                                <div class="panel panel-default review-item">
                                    <div class="panel-heading">
                                        <h3 class="panel-title">
                                            {{$index + 1}} - <span dir="auto">{{$item['title']}}</span>
                                            <span class="review-verdict review-verdict-{{$verdict}}">@if($verdict === 'right'){{__('web.answerCorrect')}}@elseif($verdict === 'wrong'){{__('web.answerWrong')}}@else{{__('web.notAnswered')}}@endif</span>
                                        </h3>
                                    </div>

                                    <div class="panel-body">
                                        <p class="review-answers">
                                            <span class="review-answers-label">{{__('web.yourAnswer')}}:</span>
                                            @if($item['chosen'] === null)
                                                <span class="review-skipped">-</span>
                                            @else
                                                <span dir="auto">{{$item['chosen']}}</span>
                                            @endif
                                        </p>

                                        @if($item['answer'] !== null)
                                            <p class="review-answers">
                                                <span class="review-answers-label">{{__('web.correctAnswer')}}:</span>
                                                <span dir="auto">{{$item['answer']}}</span>
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            @endforeach

                        </div>
                    @endif

                </div>
            </div>
            <!-- /row -->
        </div>
        <!-- /container -->

    </div>
    <!-- /Result -->
@endsection
