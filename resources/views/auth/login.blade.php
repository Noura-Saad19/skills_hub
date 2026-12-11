@extends('web.layout')

@section('title')
    Sign In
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
                        <li>{{__('web.signin')}}</li>
                    </ul>
                    <h1 class="white-text">{{__('web.signTo')}}</h1>

                </div>
            </div>
        </div>

    </div>
    <!-- /Hero-area -->

    <!-- Contact -->
    <div id="contact" class="section">

        <!-- container -->
        <div class="container">
            <!-- row -->
            <div class="row">
                <!-- login form -->
                <div class="col-md-6 col-md-offset-3">
                    <div class="contact-form">
                        <h4>{{__('web.signin')}}</h4>
                        @include('web.inc.messages')
                        <form method="post" action="{{url('login')}}">
                            @csrf
                            <label for="email" style="display:block;margin-bottom:6px">{{__('web.email')}} <span class="text-danger" aria-hidden="true">*</span></label>
                            <input id="email" class="input" type="email" name="email" value="{{ old('email') }}"
                                   placeholder="{{__('web.email')}}" required>
                            <label for="password" style="display:block;margin-bottom:6px">{{__('web.password')}} <span class="text-danger" aria-hidden="true">*</span></label>
                            <input id="password" class="input" type="password" name="password"
                                   placeholder="{{__('web.password')}}" required>
                            <input type="checkbox" name="remember" id="remember">
                            <label for="remember">{{__('web.remMe')}}</label>
                            <br>
                            <button type="submit"
                                    class="main-button icon-button pull-right">{{__('web.signin')}}</button>
                            @if(! config('demo.enabled'))
                                {{-- a demo sends no mail, so a reset link would promise a message nobody gets --}}
                                <a href="{{url('forgot-password')}}">{{__('web.forgotQuestion')}}</a>
                            @endif

                        </form>
                    </div>
                </div>
                <!-- /login form -->

            </div>
            <!-- /row -->

        </div>
        <!-- /container -->

    </div>
    <!-- /Contact -->
@endsection
