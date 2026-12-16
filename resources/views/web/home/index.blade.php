@extends('web.layout')

@section('title')
    @lang('web.homeTitle')
@endsection

@section('main')
    <!-- Home -->
    <div id="home" class="hero-area">

        <!-- Backgound Image -->
        <div class="bg-image bg-parallax overlay" style="background-image:url({{asset('web/img/home-background.jpg')}})"></div>
        <!-- /Backgound Image -->

        <div class="home-wrapper">
            <div class="container">
                <div class="row">
                    <div class="col-md-8">
                        <h1 class="white-text">@lang('web.heroTitle')</h1>
                        <p class="lead white-text">@lang('web.heroDesc')</p>
                        <a class="main-button icon-button" href="{{ $startUrl }}">@lang('web.getStartedBtn')</a>
                    </div>
                </div>
            </div>
        </div>

    </div>
    <!-- /Home -->

    <!-- Courses -->
    <div id="courses" class="section">

        <!-- container -->
        <div class="container">
            <!-- row -->
            <div class="row">
                <div class="section-header text-center">
                    <h2>@lang('web.popularExamsTitle')</h2>
                    <p class="lead">@lang('web.popularExamsDesc')</p>
                </div>
            </div>
            <!-- /row -->

            <!-- courses -->
            <div id="courses-wrapper">

                <div class="row">
                    @forelse($exams as $exam)
                        <div class="col-md-3 col-sm-6 col-xs-6">
                            <div class="course">
                                <a href="{{url("exams/show/{$exam->id}")}}" class="course-img">
                                    <img src="{{asset('uploads/'.$exam->img)}}" alt="">
                                    <i class="course-link-icon fa fa-link"></i>
                                </a>
                                <a class="course-title" href="{{url("exams/show/{$exam->id}")}}">{{$exam->name()}}</a>
                                <div class="course-details">
                                    <span class="course-category">{{$exam->skill->name()}}</span>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-md-12 text-center">
                            <p>@lang('web.noExamsYet')</p>
                        </div>
                    @endforelse
                </div>
                <!-- /row -->

            </div>
            <!-- /courses -->

            @if($moreUrl)
                <div class="row">
                    <div class="center-btn">
                        <a class="main-button icon-button" href="{{ $moreUrl }}">@lang('web.morecourses')</a>
                    </div>
                </div>
            @endif

        </div>
        <!-- container -->

    </div>
    <!-- /Courses -->

    <!-- Contact CTA -->
    <div id="contact-cta" class="section">

        <!-- Backgound Image -->
        <div class="bg-image bg-parallax overlay" style="background-image:url({{asset('web/img/cta.jpg')}})"></div>
        <!-- Backgound Image -->

        <!-- container -->
        <div class="container">

            <!-- row -->
            <div class="row">

                <div class="col-md-8 col-md-offset-2 text-center">
                    <h2 class="white-text">@lang('web.contactBtn1')</h2>
                    <p class="lead white-text">@lang('web.contactDesc')</p>
                    <a class="main-button icon-button" href="{{url('contact')}}">@lang('web.contactBtn')</a>
                </div>

            </div>
            <!-- /row -->

        </div>
        <!-- /container -->

    </div>
    <!-- /Contact CTA -->
@endsection

