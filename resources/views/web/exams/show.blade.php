@extends('web.layout')

@section('title')
    {{ __('web.exam') }} - {{$exam->name()}}
@endsection

@section('styles')
    @if(config('demo.enabled'))
        <style>
            /* one line above the start button: the demo's own note, not a warning
               about the exam, so it stays quieter than the attempt messages */
            .exam-demo-note {
                margin-bottom: 18px;
                padding: 12px 16px;
                border-inline-start: 3px solid #FF6700;
                background: #FFF7F0;
                color: #374050;
                font-size: 14px;
                line-height: 1.6;
            }
        </style>
    @endif
@endsection

@section('main')
    <!-- Hero-area -->
    <div class="hero-area section">
        <!-- Backgound Image -->
        <div class="bg-image bg-parallax overlay"
            style="background-image:url({{asset('web/img/blog-post-background.jpg')}})"></div>
        <!-- /Backgound Image -->

        <div class="container">
            <div class="row">
                <div class="col-md-10 col-md-offset-1 text-center">
                    <ul class="hero-area-tree">
                        <li><a href="{{url('/')}}">{{__('web.home')}}</a></li>
                        <li><a href="{{url("categories/show/{$exam->skill->cat->id}")}}">{{$exam->skill->cat->name()}}</a>
                        </li>
                        <li><a href="{{url("skills/show/{$exam->skill->id}")}}">{{$exam->skill->name()}}</a></li>
                        <li>{{$exam->name()}}</li>
                    </ul>
                    <h1 class="white-text">{{$exam->name()}}</h1>
                    <ul class="blog-post-meta">
                        <li>{{ \Carbon\Carbon::parse($exam->created_at)->locale(app()->getLocale())->translatedFormat('d M, Y')  }}
                        </li>
                        <li class="blog-meta-comments"><a href="#"><i class="fa fa-users"
                                    style="margin-inline-end:6px"></i>{{$exam->users()->count()}}</a></li>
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

                    @include("web.inc.messages")

                    @if(config('demo.enabled'))
                        {{-- a visitor is about to spend ten minutes here, so say that
                             the samples behind the page are replaced on a clock --}}
                        <p class="exam-demo-note">{{ __('web.demoResetNote', ['minutes' => config('demo.reset_minutes')]) }}</p>
                    @endif

                    <!-- blog post -->
                    @if (session('exam_refused'))
                        <div class="alert alert-warning" role="alert">{{ session('exam_refused') }}</div>
                    @endif

                    <div class="blog-post mb-5">
                        <p>
                            {{$exam->desc()}}
                        </p>
                    </div>
                    <!-- /blog post -->

                    @php
                        // one line per real state, and never advice the page itself
                        // will refuse: the reopen line appears only when the button does not
                        $attemptMessages = [
                            'open' => __('web.examStateOpen'),
                            'submitted' => __('web.examAlreadySubmitted'),
                            'closed' => __('web.examAttemptClosed'),
                            'expired' => __('web.examTimeEnded'),
                            'abandoned' => __('web.examAttemptAbandoned'),
                        ];
                        $attemptRunning = $attemptState === 'open';
                    @endphp

                    @if(isset($attemptMessages[$attemptState]))
                        <div class="alert {{ $attemptRunning ? 'alert-info' : 'alert-warning' }}" role="status">
                            <p>{{ $attemptMessages[$attemptState] }}</p>
                            @if($canViewStartBtn && !$attemptRunning)
                                <p>{{ __('web.examRetryAvailable') }}</p>
                            @elseif($retakeLocked)
                                <p>{{ __('web.examPassRequiresAdmin') }}</p>
                            @elseif(!$canViewStartBtn)
                                <p>{{ __('web.examAskAdminToReopen') }}</p>
                            @endif
                        </div>
                    @endif

                    <div>

                        @if($canViewStartBtn)
                            <form method="post" action="{{url("exams/start/{$exam->id}")}}">
                                @csrf

                                <button type="submit"
                                    class="main-button icon-button pull-left">{{ $attemptRunning ? __('web.continueExamBtn') : __('web.startExamBtn') }}</button>
                            </form>
                        @endif

                    </div>
                </div>
                <!-- /main blog -->

                <!-- aside blog -->
                <div id="aside" class="col-md-3">

                    <!-- exam details widget -->
                    <ul class="list-group">
                        <li class="list-group-item">{{__('web.skill')}} {{$exam->skill->name()}}</li>
                        <li class="list-group-item">{{__('web.questions')}}: {{$exam->question_no}}</li>
                        <li class="list-group-item">{{__('web.duration')}}: {{$exam->duration_mins}}</li>
                        <li class="list-group-item">{{__('web.attemptsAllowed')}}: {{$exam->attempts_allowed}}</li>
                        <li class="list-group-item">{{__('web.difficulty')}}:
                            @for($i = 1; $i <= $exam->difficulty; $i++)
                                <i class="fa fa-star"></i>
                            @endfor

                            @for($i = 1; $i <= 5 - $exam->difficulty; $i++)
                                <i class="fa fa-star-o"></i>
                            @endfor
                        </li>
                    </ul>
                    <!-- /exam details widget -->

                </div>
                <!-- /aside blog -->
            </div>
            <!-- row -->
        </div>
        <!-- container -->
    </div>
    <!-- /Blog -->
@endsection