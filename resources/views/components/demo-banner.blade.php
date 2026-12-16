{{-- The demo notice, on every page of an installation running with DEMO_MODE on.
     It says the site is a demo and links to the one login page, which offers a
     button per role, so a visitor reads one line instead of typing a password. --}}
@if(config('demo.enabled'))
    <div class="demo-banner" role="status">
        {{ __('web.demoBanner') }}
        <a href="{{ url('login') }}">{{ __('web.demoTryIt') }}</a>
    </div>
@endif
