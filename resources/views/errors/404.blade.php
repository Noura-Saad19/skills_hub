{{-- A URL that matches no route runs no route middleware, so the lang middleware
     never chose a locale for it. Honour an explicit choice from the session, otherwise
     take the browser's Accept-Language, and fall back to English. A 404 thrown inside a
     controller has a route, so none of this runs there and its locale is untouched. --}}
@php
    if (request()->route() === null) {
        $chosen = session()->has('lang') ? session('lang') : null;
        app()->setLocale($chosen ?: \App\Support\AcceptLanguage::pick(request()->header('Accept-Language')));
    }
@endphp

@extends('web.layout')

@section('title')
    {{ __('web.notFoundTitle') }}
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
                    <h1 class="white-text">404</h1>
                    <h2 class="white-text">{{ __('web.notFoundTitle') }}</h2>
                </div>
            </div>
        </div>

    </div>
    <!-- /Hero-area -->

    <div id="contact" class="section">
        <div class="container">
            <div class="row">
                <div class="col-md-8 col-md-offset-2 text-center">
                    <p>{{ __('web.notFoundText') }}</p>
                    <a href="{{url('/')}}" class="main-button icon-button">{{ __('web.notFoundHome') }}</a>
                </div>
            </div>
        </div>
    </div>
@endsection
