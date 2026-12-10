@extends('web.layout')

@section('title')
    @lang('web.resetPassword')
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
                        <li>{{__('web.resetPassword')}}</li>
                    </ul>
                    <h1 class="white-text">{{__('web.resetHero')}}</h1>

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
                        <h4>{{__('web.resetPassword')}}</h4>
                        @include('web.inc.messages')
                        <form method="post" action="{{url('reset-password')}}">
                            @csrf
                            <label for="email" style="display:block;margin-bottom:6px">{{__('web.email')}} <span class="text-danger" aria-hidden="true">*</span></label>
                            <input id="email" class="input" type="email" name="email"
                                   value="{{ old('email') }}" placeholder="{{__('web.email')}}" required>
                            <label for="password" style="display:block;margin-bottom:6px">{{__('web.password')}} <span class="text-danger" aria-hidden="true">*</span></label>
                            <input id="password" class="input" type="password" name="password"
                                   placeholder="{{__('web.password')}}" required>
                            <label for="password_confirmation" style="display:block;margin-bottom:6px">{{__('web.confpassword')}} <span class="text-danger" aria-hidden="true">*</span></label>
                            <input id="password_confirmation" class="input" type="password"
                                   name="password_confirmation" placeholder="{{__('web.confpassword')}}" required>
                            <input type="hidden" name="token" value="{{request()->route('token')}}">
                            <button type="submit"
                                    class="main-button icon-button pull-right">{{__('web.resetBtn')}}</button>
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
