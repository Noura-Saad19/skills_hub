{{-- A missing URL matches no route, so the lang middleware never ran and the page
     would always render in English; take the visitor's own choice from the session. --}}
@php
    if (session()->has('lang')) {
        app()->setLocale(session('lang'));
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
