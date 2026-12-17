@extends('web.layout')

@section('title')
    @lang('web.contact')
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
                        <li><a href="{{url('/')}}">{{ __('web.home') }}</a></li>
                        <li>{{ __('web.contact') }}</li>
                    </ul>
                    <h1 class="white-text">{{  __('web.getInTouch') }}</h1>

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
                <!-- contact form -->
                <div class="col-md-6">
                    <div class="contact-form">
                        <h4>{{__('web.sendMsg')}}</h4>
                        @include('web.inc.messages')

                        {{--                        use ajax--}}
{{--                        <form id="contact-form">--}}
                        <form method="post" action="{{url('contact/message/send')}}">
                            @csrf
                            <label for="contact-name" style="display:block;margin-bottom:6px">{{__('web.name')}} <span class="text-danger" aria-hidden="true">*</span></label>
                            <input id="contact-name" class="input" type="text" name="name" value="{{ old('name') }}"
                                   placeholder="{{__('web.name')}}" required>
                            <label for="contact-email" style="display:block;margin-bottom:6px">{{__('web.email')}} <span class="text-danger" aria-hidden="true">*</span></label>
                            <input id="contact-email" class="input" type="email" name="email" value="{{ old('email') }}"
                                   placeholder="{{__('web.email')}}" required>
                            <label for="contact-subject" style="display:block;margin-bottom:6px">{{__('web.subject')}}</label>
                            <input id="contact-subject" class="input" type="text" name="subject" value="{{ old('subject') }}"
                                   placeholder="{{__('web.subject')}}">
                            <label for="contact-body" style="display:block;margin-bottom:6px">{{__('web.enterMsg')}} <span class="text-danger" aria-hidden="true">*</span></label>
                            <textarea id="contact-body" class="input" name="body" placeholder="{{__('web.enterMsg')}}" required>{{ old('body') }}</textarea>
                            <button id="contact-form-btn" type="submit"
                                    class="main-button icon-button pull-right">{{__('web.send')}}</button>
                        </form>
                    </div>
                </div>
                <!-- /contact form -->

                <!-- contact information -->
                <div class="col-md-5 col-md-offset-1">
                    <h4>{{__('web.contactInfo')}}</h4>
                    {{-- The site has one way in: this address, and the form beside it.
                         There is no office address to print, so nothing here suggests
                         one is missing. --}}
                    <p class="contact-lead">{{__('web.contactLead')}}</p>
                    <ul class="contact-details">
                        @if($sett && filled($sett->email))
                            <li>
                                <i class="fa fa-envelope" aria-hidden="true"></i>
                                <span>{{__('web.contactEmailLabel')}}</span>
                                <a href="mailto:{{$sett->email}}">{{$sett->email}}</a>
                            </li>
                        @endif
                        {{-- A phone line is shown only when the site really has one. The
                             settings row ships with a placeholder ("000"), and printing
                             that reads as a broken page. No word label goes beside it:
                             the icon carries the meaning and the app's Arabic never
                             names a phone it does not have. --}}
                        @if($sett && filled($sett->phone) && !preg_match('/^0+$/', preg_replace('/\D/', '', $sett->phone)))
                            <li>
                                <i class="fa fa-phone" aria-hidden="true"></i>
                                <a href="tel:{{$sett->phone}}">{{$sett->phone}}</a>
                            </li>
                        @endif
                    </ul>

                </div>
                <!-- contact information -->
            </div>
            <!-- /row -->

        </div>
        <!-- /container -->

    </div>
    <!-- /Contact -->

@endsection

