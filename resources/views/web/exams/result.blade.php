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

        .review-option {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 8px;
            padding: 10px 14px;
            border: 1px solid #EBEBEB;
            border-radius: 4px;
            color: #374050;
        }

        .review-option.is-right {
            border-color: #2E7D32;
            background: #F1F8F1;
        }

        .review-option.is-wrong {
            border-color: #C62828;
            background: #FDF2F2;
        }

        .review-tag {
            flex: 0 0 auto;
            margin-inline-start: 12px;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            color: #FFF;
            white-space: nowrap;
        }

        .review-tag-right {
            background: #2E7D32;
        }

        .review-tag-wrong {
            background: #C62828;
        }

        .review-answers {
            margin-top: 14px;
            padding-top: 12px;
            border-top: 1px solid #EBEBEB;
            font-size: 14px;
            color: #798696;
        }

        .review-answers p {
            margin-bottom: 4px;
        }

        .review-answers-label {
            font-weight: 700;
            color: #374050;
        }

        .review-skipped {
            color: #C62828;
            font-weight: 700;
        }

        @media (max-width: 767px) {
            .result-stat {
                min-width: 110px;
            }

            .review-option {
                align-items: flex-start;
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

                    <div class="result-box">

                        <h3 class="result-exam" dir="auto">{{$exam->name()}}</h3>

                        <div class="result-stats">

                            <div class="result-stat result-score">
                                <span class="result-value">
                                    @if($result['score'] === null)
                                        -
                                    @else
                                        {{rtrim(rtrim(number_format((float) $result['score'], 2, '.', ''), '0'), '.')}}%
                                    @endif
                                </span>
                                <span class="result-label">{{__('web.score')}}</span>
                            </div>

                            <div class="result-stat">
                                <span class="result-value">
                                    @if($result['time_mins'] === null)
                                        -
                                    @else
                                        {{$result['time_mins']}}
                                    @endif
                                </span>
                                <span class="result-label">{{__('web.timeMins')}}</span>
                            </div>

                            @if($result['correct'] !== null)
                                <div class="result-stat result-ok">
                                    <span class="result-value" dir="ltr">{{$result['correct']}} / {{$result['total']}}</span>
                                    <span class="result-label">{{__('web.correct')}}</span>
                                </div>

                                <div class="result-stat result-bad">
                                    <span class="result-value">{{$result['wrong']}}</span>
                                    <span class="result-label">{{__('web.wrong')}}</span>
                                </div>

                                @if($result['unanswered'] > 0)
                                    <div class="result-stat">
                                        <span class="result-value">{{$result['unanswered']}}</span>
                                        <span class="result-label">{{__('web.unanswered')}}</span>
                                    </div>
                                @endif
                            @endif

                        </div>

                        <div class="result-actions">
                            <a href="{{url('profile')}}" class="main-button">{{__('web.backToProfile')}}</a>
                            <a href="{{url("skills/show/{$exam->skill_id}")}}" class="main-button">{{__('web.backToExams')}}</a>
                        </div>

                    </div>

                    {{-- the review needs the answers kept at submit time; in a brand
                         new session only the score and time are known, and this
                         whole block stays hidden --}}
                    @if($result['review'] !== null)
                        <div class="review-block">

                            <h3 class="review-title">{{__('web.reviewTitle')}}</h3>

                            @foreach($result['review'] as $index => $item)
                                <div class="panel panel-default review-item">
                                    <div class="panel-heading">
                                        <h3 class="panel-title">
                                            {{$index + 1}} - <span dir="auto">{{$item['title']}}</span>
                                        </h3>
                                    </div>

                                    <div class="panel-body">
                                        @foreach($item['options'] as $num => $text)
                                            @php
                                                $isRight = ($num == $item['right']);
                                                $isChosenWrong = ($item['chosen'] !== null && $num == $item['chosen'] && $num != $item['right']);
                                            @endphp
                                            <div class="review-option{{ $isRight ? ' is-right' : '' }}{{ $isChosenWrong ? ' is-wrong' : '' }}">
                                                <span dir="auto">{{$text}}</span>

                                                @if($isRight)
                                                    <span class="review-tag review-tag-right">{{__('web.correctAnswer')}}</span>
                                                @elseif($item['chosen'] !== null && $num == $item['chosen'])
                                                    <span class="review-tag review-tag-wrong">{{__('web.yourAnswer')}}</span>
                                                @endif
                                            </div>
                                        @endforeach

                                        <div class="review-answers">
                                            <p>
                                                <span class="review-answers-label">{{__('web.yourAnswer')}}:</span>
                                                @if($item['chosen'] === null)
                                                    <span class="review-skipped">{{__('web.notAnswered')}}</span>
                                                @else
                                                    <span dir="auto">{{$item['options'][$item['chosen']]}}</span>
                                                @endif
                                            </p>
                                            <p>
                                                <span class="review-answers-label">{{__('web.correctAnswer')}}:</span>
                                                <span dir="auto">{{$item['options'][$item['right']]}}</span>
                                            </p>
                                        </div>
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
