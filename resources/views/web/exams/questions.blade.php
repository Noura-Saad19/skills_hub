@extends('web.layout')

@section('title')
    {{ __('admin.examQuestions') }} - {{$exam->name()}}
@endsection


@section('styles')
    <link href="{{asset('web/css/TimeCircles.css')}}" rel="stylesheet">
    <noscript><style>#preloader { display: none; }</style></noscript>
    <style>
        /* the two buttons float, so the note under them has to clear both */
        .exam-actions { overflow: hidden; }
        .exam-autosave-status { margin: 10px 0 0; font-size: 13px; }
        .exam-autosave-status[data-state="failed"] { color: #a94442; }
        .exam-exit-note { margin: 8px 0 0; font-size: 13px; color: #6b7280; }

        /* Both confirmations on this page, leaving and submitting, are the same
           native dialog: Escape closes it, the page behind it is inert, and the
           browser puts the focus back on the button that opened it. */
        .exam-dialog {
            width: calc(100% - 32px);
            max-width: 460px;
            margin: auto;
            padding: 24px;
            color: #374050;
            border: 0;
            border-radius: 8px;
            box-shadow: 0 12px 32px rgba(26, 38, 54, .22);
        }
        .exam-dialog:not([open]) { display: none; }
        .exam-dialog::backdrop { background: rgba(26, 38, 54, .58); }
        .exam-dialog h2 { margin: 0 0 12px; font-size: 22px; }
        .exam-dialog p { margin-bottom: 20px; }
        .exam-dialog-actions { display: flex; flex-wrap: wrap; gap: 10px; }
    </style>
@endsection
@section('main')
    <!-- Hero-area -->
    <div class="hero-area section">

        <!-- Backgound Image -->
        <div class="bg-image bg-parallax overlay"
             style="background-image:url({{asset('web/img/blog-post-background.jpg')}}"></div>
        <!-- /Backgound Image -->

        <div class="container">
            <div class="row">
                <div class="col-md-10 col-md-offset-1 text-center">
                    <ul class="hero-area-tree">
                        <li><a href="{{url('/')}}">{{__('web.home')}}</a></li>
                        <li><a href="{{url("categories/show/{$exam->skill->cat->id}")}}">{{$exam->skill->cat->name()}}</a></li>
                        <li><a href="{{url("skills/show/{$exam->skill->id}")}}">{{$exam->skill->name()}}</a></li>
                        <li>{{$exam->name()}}</li>
                    </ul>
                    <h1 class="white-text">{{$exam->name()}}</h1>
                    <ul class="blog-post-meta">
                        <li>{{ \Carbon\Carbon::parse($exam->created_at)->locale(app()->getLocale())->translatedFormat('d M, Y')  }}</li>
                        <li class="blog-meta-comments"><a href="#"><i
                                    class="fa fa-users"></i>{{$exam->users()->count()}}</a></li>
                    </ul>
                </div>
            </div>
        </div>

    </div>
    <!-- /Hero-area -->

    <!-- Blog -->
    <div id="blog" class="section">

        <!-- container -->
        <div class="container">

            <!-- row -->
            <div class="row">

                <!-- main blog -->
                <div id="main" class="col-md-9">

                    {{-- A refused submit comes back here. Without this the page
                         looked identical to the one the student left, so a
                         rejected submission read as a button that does nothing. --}}
                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if (session('exam_refused'))
                        <div class="alert alert-warning" role="alert">{{ session('exam_refused') }}</div>
                    @endif

                    <form id="exam-submit-form" action="{{url("exams/submit/{$exam->id}")}}" method="post">
                        @csrf
                    </form>

                    <!-- blog post -->
                    <div class="blog-post mb-5"
                         data-exam-autosave="{{url("exams/answer/{$exam->id}")}}"
                         data-exam-autosave-token="{{ csrf_token() }}"
                         data-msg-saving="{{__('web.answerSaving')}}"
                         data-msg-saved="{{__('web.answerSaved')}}"
                         data-msg-failed="{{__('web.answerSaveFailed')}}">
                        @foreach($exam->questions as $index => $ques )
                            @php
                                // what the student picked before, unless the form came back
                                // with a validation error carrying the newer choice
                                $chosen = (string) old("answers.".$ques->id, $savedAnswers[$ques->id] ?? '');
                            @endphp
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <h3 class="panel-title">{{$index+1}} - <span dir="auto">{{$ques->title}}</span></h3>
                                </div>
                                <div class="panel-body">
                                    @foreach([1, 2, 3, 4] as $option)
                                        @php($optionText = $ques->{'option_'.$option})
                                        <div class="radio">
                                            <label>
                                                <input type="radio" name="answers[{{$ques->id}}]"
                                                       data-exam-answer="{{$ques->id}}"
                                                       value="{{$option}}"
                                                       @if($chosen === (string) $option) checked @endif
                                                       form="exam-submit-form">
                                                <span dir="auto">{{$optionText}}</span>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <!-- /blog post -->

                    <div class="exam-actions">
                        {{-- a real submit button for the form above: with no
                             JavaScript the browser sends the attempt on its own, and
                             the script only puts the confirmation in front of it --}}
                        <button type="submit" form="exam-submit-form" class="main-button icon-button pull-left"
                                data-exam-submit
                                data-unanswered="{{__('web.examSubmitUnanswered')}}"
                                data-confirm="{{__('web.examSubmitConfirm')}}">{{__('web.submitBtn')}}</button>
                        {{-- a link, not a button that cancels: leaving is all it does, and
                             it says so before it does it --}}
                        <a href="{{url("exams/show/{$exam->id}")}}" class="main-button icon-button btn-danger pull-left"
                           style="margin-inline-start:10px" data-exam-exit
                           aria-haspopup="dialog" aria-controls="exam-exit-dialog">{{__('web.examExitBtn')}}</a>
                    </div>
                    <p class="exam-exit-note">{{__('web.examExitNote')}}</p>
                    <dialog id="exam-exit-dialog" class="exam-dialog"
                            aria-labelledby="exam-exit-title" aria-describedby="exam-exit-description">
                        <h2 id="exam-exit-title">{{__('web.examExitBtn')}}</h2>
                        <p id="exam-exit-description">{{__('web.examExitConfirm')}}</p>
                        <form method="dialog" class="exam-dialog-actions" data-busy="off">
                            <button type="submit" class="btn btn-default" autofocus>{{__('web.examExitStay')}}</button>
                            <a href="{{url("exams/show/{$exam->id}")}}" class="main-button btn-danger">{{__('web.examExitBtn')}}</a>
                        </form>
                    </dialog>

                    {{-- The confirmation the submit button opens: the same dialog
                         the way out uses, so both ask the same way. A native element
                         rather than a modal library: the page has no Bootstrap
                         JavaScript on it, and this needs none. --}}
                    <dialog id="exam-submit-dialog" class="exam-dialog"
                            aria-labelledby="exam-submit-title" aria-describedby="exam-submit-summary">
                        <h2 id="exam-submit-title">{{__('web.examSubmitConfirmTitle')}}</h2>
                        <p id="exam-submit-summary" data-exam-submit-summary></p>
                        <form method="dialog" class="exam-dialog-actions" data-busy="off">
                            <button type="submit" value="stay" class="btn btn-default" autofocus
                                    data-exam-submit-no>{{__('web.examSubmitNo')}}</button>
                            <button type="submit" value="send" class="main-button icon-button"
                                    data-exam-submit-yes>{{__('web.examSubmitYes')}}</button>
                        </form>
                    </dialog>
                    <p class="exam-autosave-status" data-exam-autosave-status role="status" aria-live="polite"></p>
                </div>
                <!-- /main blog -->

                <!-- aside blog -->
                <div id="aside" class="col-md-3">

                    <!-- exam details widget -->
                    <ul class="list-group">
                        <li class="list-group-item">{{__('web.skill')}} {{$exam->skill->name()}}</li>
                        <li class="list-group-item">{{__('web.questions')}}: {{$exam->question_no}}</li>
                        <li class="list-group-item">{{__('web.duration')}}: {{$exam->duration_mins}}</li>
                        <li class="list-group-item">{{__('web.difficulty')}}:
                            @for($i=1;$i<=$exam->difficulty;$i++)
                                <i class="fa fa-star"></i>
                            @endfor

                            @for($i=1;$i<= 5- $exam->difficulty;$i++)
                                <i class="fa fa-star-o"></i>
                            @endfor
                        </li>
                    </ul>
                    <!-- /exam details widget -->

                    {{-- the hour ring is drawn only when an hour or more is left:
                         the page carries that as a flag instead of deciding it in the
                         script, so it can be read and tested --}}
                    <div class="duration-countdown" data-timer="{{$remainingSeconds }}"
                         data-hours="{{ $remainingSeconds >= 3600 ? '1' : '0' }}"></div>
                </div>
                <!-- /aside blog -->

            </div>
            <!-- row -->

        </div>
        <!-- container -->

    </div>
    <!-- /Blog -->
@endsection

@section('scripts')
    <script type="text/javascript" src="{{asset('web/js/TimeCircles.js')}}"></script>
    <script src="{{asset('js/exam-autosave.js')}}"></script>
    <script src="{{asset('js/exam-exit.js')}}"></script>
    <script src="{{asset('js/exam-submit.js')}}"></script>
    <script>
        // TimeCircles returns its own instance, not the jQuery object, and the
        // listener method is addListener: chaining addEventListener onto the
        // jQuery result threw and left the auto-submit on timeout unattached.
        var examTimer = $(".duration-countdown").TimeCircles(
            {
                time: {
                    Days: {
                        show: false
                    },
                    // a ten minute exam has no hours to count, and a ring that
                    // always reads 0 HOURS is noise: the ring is drawn only when
                    // the page says an hour or more is left
                    Hours: {
                        show: $(".duration-countdown").data("hours") == 1,
                        text: @json(__('web.timerHours'))
                    },
                    Minutes: {
                        text: @json(__('web.timerMinutes'))
                    },
                    Seconds: {
                        text: @json(__('web.timerSeconds'))
                    }
                },
                count_past_zero: false,
            }
        );

        examTimer.addListener(function (unit, value, total) {
            if (total <= 0) {
                   $("#exam-submit-form").submit();
            }
        });
    </script>
@endsection
