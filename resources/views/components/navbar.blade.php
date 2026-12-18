{{--
    The public navigation.

    One menu serves two shapes. On a wide screen it is the row of links beside the
    logo. On a phone the theme turns it into a drawer, and this file gives that
    drawer the parts it needs to read as a sheet rather than as a panel with a
    stray cross: a head of its own holding the mark and the control that closes it,
    the links as full-width rows with the current one marked, and the language
    switch pinned to the foot instead of trailing the list with empty space under
    it. The stylesheet is css/nav-sheet.css and the behaviour is js/nav-sheet.js.
--}}
@php
    $isHome = request()->is('/');
    $isCategories = request()->is('categories/*');
    $isContact = request()->is('contact');
    $isProfile = request()->is('profile*');
    $isDashboard = request()->is('dashboard*');
@endphp

<!-- Navigation -->
<nav id="nav" aria-label="@lang('web.menu')">
    {{-- the sheet's own head: shown on a phone, hidden on a wide screen --}}
    <div class="nav-sheet__head">
        <a class="nav-sheet__mark" href="{{url('/')}}" aria-label="{{ \App\Support\Site::name() }}">
            <img src="{{ \App\Support\Site::logoUrl() }}" alt="{{ \App\Support\Site::name() }}">
        </a>
        <button type="button" class="nav-sheet__close" data-nav-close aria-label="@lang('web.closeMenu')">
            <i class="fa fa-times" aria-hidden="true"></i>
        </button>
    </div>

    <ul class="main-menu nav navbar-nav navbar-right">
        <li class="{{ $isHome ? 'is-active' : '' }}">
            <a href="{{url('/')}}" @if($isHome) aria-current="page" @endif>@lang('web.home')</a>
        </li>
        <li class="dropdown {{ $isCategories ? 'is-active' : '' }}">
            <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true"
               aria-expanded="false">@lang('web.cats') <span class="caret"></span></a>
            <ul class="dropdown-menu">
                @foreach($cats as $cat)
                    <li><a href="{{url("categories/show/$cat->id")}}">
                            {{$cat->name()}}
                        </a></li>
                @endforeach
            </ul>
        </li>

        <li class="{{ $isContact ? 'is-active' : '' }}">
            <a href="{{url("contact")}}" @if($isContact) aria-current="page" @endif>@lang('web.contact')</a>
        </li>
        @guest
            <li><a href="{{url('login')}}">@lang('web.signin')</a></li>
            @if(! config('demo.enabled'))
                {{-- a demo hands out a student account to sign in with; sign-up is closed --}}
                <li><a href="{{url('register')}}">@lang('web.signup')</a></li>
            @endif
        @endguest
        @auth
            @if(\Illuminate\Support\Facades\Auth::user()->role->name =='student')
            <li class="{{ $isProfile ? 'is-active' : '' }}">
                <a href="{{url('profile')}}" @if($isProfile) aria-current="page" @endif>@lang('web.profile')</a>
            </li>
            @else
                <li class="{{ $isDashboard ? 'is-active' : '' }}">
                    <a href="{{url('dashboard')}}" @if($isDashboard) aria-current="page" @endif>@lang('web.dashboard')</a>
                </li>

            @endif
            {{-- signing out is a POST, so it is a form and not a link: the link
                 this replaced pointed at /login and only worked while the script
                 below it ran, so with JavaScript off it signed nobody out --}}
            <li>
                <form method="post" action="{{url('logout')}}">
                    @csrf
                    <button type="submit" class="nav-signout">@lang('web.logout')</button>
                </form>
            </li>
        @endauth
        <li class="nav-lang">
            <a href="{{url('lang/set/' . (app()->getLocale() == 'ar' ? 'en' : 'ar'))}}"
               title="{{app()->getLocale() == 'ar' ? 'English' : 'عربي'}}">
                <i class="fa fa-globe" aria-hidden="true"></i> {{app()->getLocale() == 'ar' ? 'English' : 'عربي'}}
            </a>
        </li>
        @auth
            {{-- the bell is its own control, not another word in the menu: it
                 stands at the end of the row, behind a rule, with room on both
                 sides. Placed between the sign-out link and the language switch
                 it leaned on both and read as part of the text. --}}
            <li class="notification-nav-item">@include('web.inc.notification-bell', ['variant' => 'web'])</li>
        @endauth

    </ul>
</nav>
<!-- /Navigation -->
