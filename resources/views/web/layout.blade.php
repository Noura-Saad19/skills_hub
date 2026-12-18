<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}"
      data-msg-required="{{ __('web.requiredField') }}" data-msg-email="{{ __('web.invalidEmail') }}"
      data-msg-busy="{{ __('web.busy') }}">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- The above 3 meta tags *must* come first in the head; any other head content must come *after* these tags -->

    <title>{{ \App\Support\Site::name() }} - @yield('title')</title>

    {{-- the tab icon the dashboard's settings page controls --}}
    <link rel="icon" href="{{ \App\Support\Site::faviconUrl() }}">
    <link rel="apple-touch-icon" href="{{ \App\Support\Site::faviconUrl() }}">

    <!-- Google font -->
    <link href="https://fonts.googleapis.com/css?family=Lato:700%7CMontserrat:400,600" rel="stylesheet">

    <!-- Bootstrap -->
    <link type="text/css" rel="stylesheet" href="{{asset('web/css/bootstrap.min.css')}}"/>

    <!-- Font Awesome Icon -->
    <link rel="stylesheet" href="{{asset('web/css/font-awesome.min.css')}}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">


    <!-- Custom stlylesheet -->
    <link type="text/css" rel="stylesheet" href="{{asset('web/css/style.css')}}"/>
    <link type="text/css" rel="stylesheet" href="{{asset('css/form-busy.css')}}"/>
    <!-- button states: fixes the danger button's unreadable pressed colour -->
    <link type="text/css" rel="stylesheet" href="{{asset('web/css/buttons.css')}}"/>
    <!-- the phone drawer: a sheet that fits its content, with its own head and foot -->
    <link type="text/css" rel="stylesheet" href="{{ \App\Support\Asset::url('css/nav-sheet.css') }}"/>
    <!-- the bell and the panel it opens. The version is the file's own timestamp,
         so a deploy that changes this file cannot leave a reader's browser pairing
         an old copy with new markup -->
    <link type="text/css" rel="stylesheet" href="{{ \App\Support\Asset::url('css/notifications.css') }}"/>
    @if(config('demo.enabled'))
        <link type="text/css" rel="stylesheet" href="{{asset('css/demo-banner.css')}}"/>
        <script defer src="{{asset('js/demo-countdown.js')}}"></script>
    @endif
    @if(app()->getLocale() == 'ar')
        <!-- RTL shim, Arabic only -->
        <link type="text/css" rel="stylesheet" href="{{asset('web/css/rtl.css')}}"/>
    @endif
    {{-- the primary colour the dashboard's settings page controls --}}
    <style>{!! \App\Support\Site::brandStyle() !!}</style>


@yield('styles')

{{--<!-- HTML5 shim and Respond.js for IE8 support of HTML5 elements and media queries -->--}}
{{--    <!-- WARNING: Respond.js doesn't work if you view the page via file:// -->--}}
{{--    <!--[if lt IE 9]>--}}

{{--    <script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>--}}
{{--    <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>--}}

{{--    <![endif]-->--}}



</head>
<body>

@include('components.demo-banner')

<!-- Header -->
<header id="header">
    <div class="container">

        <div class="navbar-header">
            <!-- Logo -->
            <div class="navbar-brand">
                <a class="logo" href="{{url('/')}}">
                    <img src="{{ \App\Support\Site::logoUrl() }}" alt="{{ \App\Support\Site::name() }}">
                </a>
            </div>
            <!-- /Logo -->

            <!-- Mobile toggle: it opens the sheet, and says so to a screen reader -->
            <button class="navbar-toggle" type="button" aria-controls="nav" aria-expanded="false"
                    aria-label="@lang('web.openMenu')">
                <span></span>
            </button>
            <!-- /Mobile toggle -->

            {{-- On a phone the menu collapses into that button, so the bell is
                 placed beside it rather than inside the closed drawer: a notice
                 you have to open a menu to find is a notice you miss. --}}
            @auth
                <div class="header-bell-mobile">@include('web.inc.notification-bell', ['variant' => 'web'])</div>
            @endauth

        </div>

        <!-- Navigation -->
        <x-navbar></x-navbar>
        <!-- Navigation -->

    </div>
    {{-- The page behind the sheet is dimmed and cannot be tapped while it is open.
         It sits inside the header, after the menu, because the header carries a
         z-index and is therefore a stacking context of its own: a backdrop outside
         it painted over the sheet instead of under it, which greyed the sheet and
         swallowed every tap on it. --}}
    <div class="nav-backdrop" data-nav-backdrop aria-hidden="true"></div>
</header>
<!-- /Header -->

@yield('main')

<!-- Footer -->
<footer id="footer" class="section">

    <!-- container -->
    <div class="container">

        <!-- row -->
        <div id="bottom-footer" class="row">

            <x-social-links></x-social-links>

            <!-- copyright -->
            <div class="col-md-8 col-md-pull-4">
                <div class="footer-copyright">
                    <span>@lang('web.footerCopyright', ['year' => date('Y'), 'site' => e(\App\Support\Site::name()), 'heart' => '<i class="fa fa-heart-o" aria-hidden="true"></i>', 'brand' => '<a href="' . url('/') . '">' . e(\App\Support\Site::name()) . '</a>'])</span>
                </div>
            </div>
            <!-- /copyright -->

        </div>
        <!-- row -->

    </div>
    <!-- /container -->

</footer>
<!-- /Footer -->

<!-- preloader -->
<div id='preloader'>
    <div class='preloader'></div>
</div>
<!-- /preloader -->


<!-- jQuery Plugins -->
<script type="text/javascript" src="{{asset('web/js/jquery.min.js')}}"></script>
<script type="text/javascript" src="{{asset('web/js/bootstrap.min.js')}}"></script>
<script type="text/javascript" src="{{asset('web/js/main.js')}}"></script>
{{-- the drawer's own behaviour: the close control, the backdrop, Escape, and a
     page behind it that does not scroll --}}
<script src="{{ \App\Support\Asset::url('js/nav-sheet.js') }}"></script>
<script type="text/javascript" src="{{asset('web/js/form-validation.js')}}"></script>
<!-- one waiting state for every form: the buttons disable themselves and show a
     spinner while the request is on its way -->
<script src="{{asset('js/form-busy.js')}}"></script>

<script  src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
{{-- the bell's panel: opens in place, refreshes itself, and closes on Escape or a
     click outside it --}}
<script src="{{ \App\Support\Asset::url('js/notification-menu.js') }}"></script>


{{-- The public real-time notice is for signed-in students only: a guest gets no
     script tag at all, and nobody but a student is authorized on the private
     channel. The key and cluster come from the broadcasting config rather than
     being written into the view, and the browser signs its subscription through
     Laravel's broadcasting auth endpoint with the session's CSRF token. --}}
@if(config('broadcasting.default') === 'pusher' && config('broadcasting.connections.pusher.key') && auth()->check() && optional(auth()->user()->role)->name === 'student')
    <script src="https://js.pusher.com/7.2/pusher.min.js"></script>
    <script>

        // Enable pusher logging - don't include this in production
        Pusher.logToConsole = @json(config('app.debug'));
        var pusher = new Pusher(@json(config('broadcasting.connections.pusher.key')), {
            cluster: @json(config('broadcasting.connections.pusher.options.cluster') ?: 'eu'),
            authEndpoint: @json(url('broadcasting/auth')),
            auth: {
                headers: { 'X-CSRF-Token': @json(csrf_token()) }
            }
        });

        var channel = pusher.subscribe('private-notifications-channel');
        channel.bind('exam-added', function (data) {
            if (!data || !data.url || !window.toastr) {
                return;
            }

            var lang = document.documentElement.getAttribute('lang') || 'en';
            var title = (data.title && (data.title[lang] || data.title.en)) || '';
            var rtl = document.documentElement.getAttribute('dir') === 'rtl';

            toastr.success(title, @json(__('web.examAdded')), {
                positionClass: rtl ? 'toast-bottom-left' : 'toast-bottom-right',
                onclick: function () {
                    window.location.href = data.url;
                }
            });

            // On a short page the footer sits inside the viewport, so lift the
            // toast clear of it instead of printing it over the footer text.
            var container = document.getElementById('toast-container');
            var footer = document.querySelector('footer');

            if (container) {
                var gap = footer ? window.innerHeight - footer.getBoundingClientRect().top : 0;
                container.style.bottom = gap > 0 ? (gap + 12) + 'px' : '';
            }
        });
    </script>
@endif
@yield('scripts')
</body>
</html>
