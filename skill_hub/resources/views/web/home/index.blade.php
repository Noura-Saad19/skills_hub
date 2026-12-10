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
                        <a class="main-button icon-button" href="#">@lang('web.getStartedBtn')</a>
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

                <!-- row -->
                <div class="row">

                    <!-- single course -->
                    <div class="col-md-3 col-sm-6 col-xs-6">
                        <div class="course">
                            <a href="#" class="course-img">
                                <img src="{{asset('uploads/exams/exam1.jpg')}}" alt="">
                                <i class="course-link-icon fa fa-link"></i>
                            </a>
                            <a class="course-title" href="#">@lang('web.demoTitle1')</a>
                            <div class="course-details">
                                <span class="course-category">@lang('web.demoCat1')</span>
                            </div>
                        </div>
                    </div>
                    <!-- /single course -->

                    <!-- single course -->
                    <div class="col-md-3 col-sm-6 col-xs-6">
                        <div class="course">
                            <a href="#" class="course-img">
                                <img src="{{asset('uploads/exams/exam2.jpg')}}" alt="">
                                <i class="course-link-icon fa fa-link"></i>
                            </a>
                            <a class="course-title" href="#">@lang('web.demoTitle2')</a>
                            <div class="course-details">
                                <span class="course-category">@lang('web.demoCat2')</span>
                            </div>
                        </div>
                    </div>
                    <!-- /single course -->

                    <!-- single course -->
                    <div class="col-md-3 col-sm-6 col-xs-6">
                        <div class="course">
                            <a href="#" class="course-img">
                                <img src="{{asset('uploads/exams/exam3.jpg')}}" alt="">
                                <i class="course-link-icon fa fa-link"></i>
                            </a>
                            <a class="course-title" href="#">@lang('web.demoTitle3')</a>
                            <div class="course-details">
                                <span class="course-category">@lang('web.demoCat3')</span>
                            </div>
                        </div>
                    </div>
                    <!-- /single course -->

                    <div class="col-md-3 col-sm-6 col-xs-6">
                        <div class="course">
                            <a href="#" class="course-img">
                                <img src="{{asset('uploads/exams/exam4.jpg')}}" alt="">
                                <i class="course-link-icon fa fa-link"></i>
                            </a>
                            <a class="course-title" href="#">@lang('web.demoTitle4')</a>
                            <div class="course-details">
                                <span class="course-category">@lang('web.demoCat4')</span>
                            </div>
                        </div>
                    </div>
                    <!-- /single course -->

                </div>
                <!-- /row -->

                <!-- row -->
                <div class="row">

                    <!-- single course -->
                    <div class="col-md-3 col-sm-6 col-xs-6">
                        <div class="course">
                            <a href="#" class="course-img">
                                <img src="{{asset('uploads/exams/exam5.jpg')}}" alt="">
                                <i class="course-link-icon fa fa-link"></i>
                            </a>
                            <a class="course-title" href="#">@lang('web.demoTitle5')</a>
                            <div class="course-details">
                                <span class="course-category">@lang('web.demoCat5')</span>
                            </div>
                        </div>
                    </div>
                    <!-- /single course -->

                    <!-- single course -->
                    <div class="col-md-3 col-sm-6 col-xs-6">
                        <div class="course">
                            <a href="#" class="course-img">
                                <img src="{{asset('uploads/exams/exam6.jpg')}}" alt="">
                                <i class="course-link-icon fa fa-link"></i>
                            </a>
                            <a class="course-title" href="#">@lang('web.demoTitle6')</a>
                            <div class="course-details">
                                <span class="course-category">@lang('web.demoCat6')</span>
                            </div>
                        </div>
                    </div>
                    <!-- /single course -->

                    <!-- single course -->
                    <div class="col-md-3 col-sm-6 col-xs-6">
                        <div class="course">
                            <a href="#" class="course-img">
                                <img src="{{asset('uploads/exams/exam7.jpg')}}" alt="">
                                <i class="course-link-icon fa fa-link"></i>
                            </a>
                            <a class="course-title" href="#">@lang('web.demoTitle7')</a>
                            <div class="course-details">
                                <span class="course-category">@lang('web.demoCat7')</span>
                            </div>
                        </div>
                    </div>
                    <!-- /single course -->


                    <!-- single course -->
                    <div class="col-md-3 col-sm-6 col-xs-6">
                        <div class="course">
                            <a href="#" class="course-img">
                                <img src="{{asset('uploads/exams/exam8.jpg')}}" alt="">
                                <i class="course-link-icon fa fa-link"></i>
                            </a>
                            <a class="course-title" href="#">@lang('web.demoTitle8')</a>
                            <div class="course-details">
                                <span class="course-category">@lang('web.demoCat8')</span>
                            </div>
                        </div>
                    </div>
                    <!-- /single course -->

                </div>
                <!-- /row -->

            </div>
            <!-- /courses -->

            <div class="row">
                <div class="center-btn">
                    <a class="main-button icon-button" href="#">@lang('web.morecourses')</a>
                </div>
            </div>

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

