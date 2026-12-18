<!-- Navigation -->
<nav id="nav">
    <ul class="main-menu nav navbar-nav navbar-right">
        <li><a href="{{url('/')}}">@lang('web.home')</a></li>
        <li class="dropdown">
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

        <li><a href="{{url("contact")}}">@lang('web.contact')</a></li>
        @guest
            <li><a href="{{url('login')}}">@lang('web.signin')</a></li>
            @if(! config('demo.enabled'))
                {{-- a demo hands out a student account to sign in with; sign-up is closed --}}
                <li><a href="{{url('register')}}">@lang('web.signup')</a></li>
            @endif
        @endguest
        @auth
            @if(\Illuminate\Support\Facades\Auth::user()->role->name =='student')
            <li><a href="{{url('profile')}}" >@lang('web.profile')</a></li>
            @else
                <li><a href="{{url('dashboard')}}" >@lang('web.dashboard')</a></li>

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
        <li>
            <a href="{{url('lang/set/' . (app()->getLocale() == 'ar' ? 'en' : 'ar'))}}"
               title="{{app()->getLocale() == 'ar' ? 'English' : 'عربي'}}">
                <i class="fa fa-globe"></i> {{app()->getLocale() == 'ar' ? 'English' : 'عربي'}}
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
