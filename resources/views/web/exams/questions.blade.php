@extends('web.layout')

@section('title')
    {{ __('admin.examQuestions') }} - {{$exam->name()}}
@endsection


@section('styles')
    <link href="{{asset('web/css/TimeCircles.css')}}" rel="stylesheet">
    <style>
        /* the two buttons float, so the note under them has to clear both */
        .exam-actions { overflow: hidden; }
        .exam-autosave-status { margin: 10px 0 0; font-size: 13px; }
        .exam-autosave-status[data-state="failed"] { color: #a94442; }
        .exam-exit-note { margin: 8px 0 0; font-size: 13px; color: #6b7280; }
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
                        <button type="button" class="main-button icon-button pull-left"
                                data-exam-submit
                                data-unanswered="{{__('web.examSubmitUnanswered')}}"
                                data-confirm="{{__('web.examSubmitConfirm')}}">{{__('web.submitBtn')}}</button>
                        {{-- a link, not a button that cancels: leaving is all it does, and
                             it says so before it does it --}}
                        <a href="{{url("exams/show/{$exam->id}")}}" class="main-button icon-button btn-danger pull-left"
                           style="margin-inline-start:10px" data-exam-exit
                           data-confirm="{{__('web.examExitConfirm')}}">{{__('web.examExitBtn')}}</a>
                    </div>
                    <p class="exam-exit-note">{{__('web.examExitNote')}}</p>

                    {{-- The confirmation the submit button opens. A plain
                         element rather than a modal library: the page has no
                         Bootstrap JavaScript on it, and this needs none. --}}
                    <div class="exam-submit-modal" data-exam-submit-modal hidden>
                        <div class="exam-submit-modal-box" role="dialog" aria-modal="true"
                             aria-labelledby="exam-submit-modal-title">
                            <h4 id="exam-submit-modal-title">{{__('web.examSubmitConfirmTitle')}}</h4>
                            <p data-exam-submit-summary></p>
                            <p class="exam-submit-modal-actions">
                                <button type="button" class="main-button icon-button" data-exam-submit-yes>{{__('web.examSubmitYes')}}</button>
                                <button type="button" class="btn btn-default" data-exam-submit-no>{{__('web.examSubmitNo')}}</button>
                            </p>
                        </div>
                    </div>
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

                    <div class="duration-countdown" data-timer="{{$remainingSeconds }}"></div>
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
                    Hours: {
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
