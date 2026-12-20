<!DOCTYPE html>
<!--
This is a starter template page. Use this page to start your new project from
scratch. This page gets rid of all links and provides the needed markup only.
-->
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}"
      data-msg-busy="{{ __('admin.busy') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="x-ua-compatible" content="ie=edge">

    <title>{{ \App\Support\Site::name() }} - @lang('admin.dashboard')</title>

    {{-- the tab icon the settings page controls; without one the browser draws
         its own grey globe --}}
    <link rel="icon" href="{{ \App\Support\Site::faviconUrl() }}">
    <link rel="apple-touch-icon" href="{{ \App\Support\Site::faviconUrl() }}">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="{{asset(url('admin/css/fontawesome.all.css'))}} ">
    <!-- Theme style -->
    <link rel="stylesheet" href="{{asset(url('admin/css/adminlte.css'))}}">
    <link rel="stylesheet" href="{{asset('css/form-busy.css')}}">
    <link rel="stylesheet" href="{{asset('css/image-input.css')}}">
    <link rel="stylesheet" href="{{asset('css/searchable-select.css')}}">
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/notifications.css') }}">
    @if(config('demo.enabled'))
        <link rel="stylesheet" href="{{asset('css/demo-banner.css')}}">
        <script defer src="{{asset('js/demo-countdown.js')}}"></script>
    @endif
    @if(app()->getLocale() == 'ar')
        <!-- RTL overrides, Arabic only -->
        <link rel="stylesheet" href="{{asset(url('admin/css/rtl.css'))}}">
    @endif
    {{-- the primary colour the settings page controls --}}
    <style>{!! \App\Support\Site::brandStyle() !!}</style>
    <!-- Google Font: Source Sans Pro -->
    <link href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700" rel="stylesheet">
    <style>
        /* the sidebar user block opens the profile page */
        a.user-panel {
            color: inherit;
            text-decoration: none;
            border-radius: .25rem;
        }

        a.user-panel:hover {
            background-color: rgba(255, 255, 255, .05);
        }
        /* A dashboard card opens its page from anywhere on the card: the footer is
           the anchor and Bootstrap's stretched-link spreads it over the card. That
           only works when the card, not the footer, is the positioned ancestor. */
        .small-box > .small-box-footer {
            position: static;
        }

        /* index and detail cards take the whole content width, in both directions */
        .content .col-md-10.offset-md-1 {
            flex: 0 0 100%;
            max-width: 100%;
            margin-left: 0;
            margin-right: 0;
        }

    </style>
    @yield('styles')

    <style>
        /* Empty table state, one rule for every admin table. A table with no rows
           gets a single centred cell (added by the script at the bottom of this
           layout), so it reads as "nothing here yet" instead of a broken table. */
        .table-empty {
            text-align: center !important;
            padding: 56px 15px !important;
            color: #798696;
            font-size: 15px;
            border-bottom: 0 !important;
        }
    </style>

</head>
<body class="hold-transition sidebar-mini">
@include('components.demo-banner')
<div class="wrapper">
@php
    $roleName = optional(Auth::user()->role)->name;
    $roleLabel = trans()->has('admin.roles.' . $roleName) ? __('admin.roles.' . $roleName) : $roleName;
@endphp

    <!-- Navbar -->
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <!-- Left navbar links -->
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
            </li>
        </ul>

        <!-- View site, profile, language switch and logout.
             Below the sm breakpoint the labels are hidden and the icons carry the
             link on their own, so the row stays on one line on a phone. The
             aria-label keeps the name for a screen reader once the span is hidden. -->
        <ul class="navbar-nav ml-auto">
            {{-- the bell sits in the top bar, first in the row of icons, so a new
                 notice is one tap away from anywhere in the dashboard --}}
            <li class="nav-item d-flex align-items-center pr-1">
                @include('web.inc.notification-bell', ['variant' => 'admin'])
            </li>
            <li class="nav-item">
                <a class="nav-link" href="{{url('/')}}" target="_blank" rel="noopener"
                   title="@lang('admin.viewSite')" aria-label="@lang('admin.viewSite')">
                    <i class="fas fa-external-link-alt"></i><span class="d-none d-sm-inline"> @lang('admin.viewSite')</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="{{url('dashboard/profile')}}"
                   title="@lang('admin.profile')" aria-label="@lang('admin.profile')">
                    <i class="fas fa-user"></i><span class="d-none d-sm-inline"> @lang('admin.profile')</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="{{url('lang/set/' . (app()->getLocale() == 'ar' ? 'en' : 'ar'))}}"
                   title="{{app()->getLocale() == 'ar' ? 'English' : 'عربي'}}"
                   aria-label="{{app()->getLocale() == 'ar' ? 'English' : 'عربي'}}">
                    <i class="fas fa-globe"></i><span class="d-none d-sm-inline"> {{app()->getLocale() == 'ar' ? 'English' : 'عربي'}}</span>
                </a>
            </li>
            <li class="nav-item">
                {{-- a POST, like the public site's sign-out: a link cannot sign
                     anyone out without JavaScript, and this one pointed at /login --}}
                <form method="post" action="{{url('logout')}}" class="logout-form">
                    @csrf
                    <button type="submit" class="nav-link logout-button"
                            title="@lang('admin.logout')" aria-label="@lang('admin.logout')">
                        <i class="fas fa-sign-out-alt"></i><span class="d-none d-sm-inline"> @lang('admin.logout')</span>
                    </button>
                </form>
            </li>
        </ul>
    </nav>
    <!-- /.navbar -->

    <!-- Main Sidebar Container -->
    <aside class="main-sidebar sidebar-dark-primary elevation-4">
        <!-- Brand Logo -->
        <a href="{{url('dashboard')}}" class="brand-link">
            @if(trim((string) optional(\App\Support\Site::settings())->logo) !== '')
                <img src="{{ \App\Support\Site::logoUrl() }}" alt="{{ \App\Support\Site::name() }}"
                     class="brand-mark">
            @else
                <span class="brand-text font-weight-light">{{ \App\Support\Site::name() }}</span>
            @endif
        </a>

        <!-- Sidebar -->
        <div class="sidebar">
            <!-- Sidebar user panel (optional) -->
            <a href="{{url('dashboard/profile')}}" class="user-panel mt-3 pb-3 mb-3 d-flex">
                <div class="image">
                    <img src="{{asset(url('admin/img/user-profile.jpg'))}}" class="img-circle elevation-2" alt=""
                         alt="User Image">
                </div>
                <div class="info">
                    <span class="d-block">
                        {{Auth::user()->name}}<br>
                        <span style="font-size: .8rem;">{{$roleLabel}}</span>
                    </span>
                </div>
            </a>

            <!-- Sidebar Menu -->
            <nav class="mt-2">
                <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu"
                    data-accordion="false">
                    <!-- Add icons to the links using the .nav-icon class
                         with font-awesome or any other icon font library -->
                    <li class="nav-item">
                        <a href="{{url('dashboard')}}" class="nav-link {{request()->is('dashboard') ? 'active' : ''}}">
                            <i class="nav-icon fas fa-tachometer-alt"></i>
                            <p>
                                @lang('admin.dashboard')
                            </p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{url('/dashboard/categories')}}" class="nav-link {{request()->is('dashboard/categories', 'dashboard/categories/*') ? 'active' : ''}}">
                            <i class="nav-icon fas fa-list"></i>
                            <p>
                                @lang('admin.categories')
                            </p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{url('/dashboard/skills')}}" class="nav-link {{request()->is('dashboard/skills', 'dashboard/skills/*') ? 'active' : ''}}">
                            <i class="nav-icon fas fa-brain"></i>
                            <p>
                                @lang('admin.skills')
                            </p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{url('/dashboard/exams')}}" class="nav-link {{request()->is('dashboard/exams', 'dashboard/exams/*') ? 'active' : ''}}">
                            <i class="nav-icon fas fa-clipboard"></i>
                            <p>
                                @lang('admin.exams')
                            </p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{url('/dashboard/students')}}" class="nav-link {{request()->is('dashboard/students', 'dashboard/students/*') ? 'active' : ''}}">
                            <i class="nav-icon fas fa-user-graduate"></i>
                            <p>
                                @lang('admin.students')
                            </p>
                        </a>
                    </li>
                    @if(\Illuminate\Support\Facades\Auth::user()->role->name == 'superadmin')
                    <li class="nav-item">
                        <a href="{{url('/dashboard/admins')}}" class="nav-link {{request()->is('dashboard/admins', 'dashboard/admins/*') ? 'active' : ''}}">
                            <i class="nav-icon fas fa-user-cog"></i>
                            <p>
                                @lang('admin.admins')
                            </p>
                        </a>
                    </li>
                    @endif

                    @php($unreadMessages = \App\Models\Message::unread()->count())
                    <li class="nav-item">
                        <a href="{{url('/dashboard/messages')}}" class="nav-link {{request()->is('dashboard/messages', 'dashboard/messages/*') ? 'active' : ''}}">
                            <i class="nav-icon fas fa-envelope"></i>
                            <p>
                                @lang('admin.messages')
                                {{-- the count of messages nobody has opened; no badge at all when there are none --}}
                                @if($unreadMessages > 0)
                                    <span class="right badge badge-danger"
                                          data-unread-messages="{{ $unreadMessages }}"
                                          title="@lang('admin.unreadMessages')">{{ $unreadMessages }}</span>
                                @endif
                            </p>
                        </a>
                    </li>

                    {{-- the site's own settings: what it is called, its marks and
                         its colour. Both dashboard roles may open it, because it
                         describes the site rather than any one account. --}}
                    <li class="nav-item">
                        <a href="{{url('/dashboard/settings')}}" class="nav-link {{request()->is('dashboard/settings', 'dashboard/settings/*') ? 'active' : ''}}">
                            <i class="nav-icon fas fa-cog"></i>
                            <p>
                                @lang('admin.siteSettings')
                            </p>
                        </a>
                    </li>
                </ul>
            </nav>
            <!-- /.sidebar-menu -->
        </div>
        <!-- /.sidebar -->
    </aside>


@yield('main')

<!-- Control Sidebar -->
    <aside class="control-sidebar control-sidebar-dark">
        <!-- Control sidebar content goes here -->
        <div class="p-3">
            <h5>Title</h5>
            <p>Sidebar content</p>
        </div>
    </aside>
    <!-- /.control-sidebar -->

    <!-- Main Footer -->
    <footer class="main-footer">
        <!-- To the right -->
        <div class="float-right d-none d-sm-inline">
            @lang('admin.footerNote')
        </div>
        <!-- Default to the left -->
        <strong>@lang('admin.copyright') <a href="https://adminlte.io">AdminLTE.io</a>.</strong> @lang('admin.rightsReserved')
    </footer>
</div>
<!-- ./wrapper -->

<!-- REQUIRED SCRIPTS -->

<!-- jQuery -->
<script src="{{asset(url('admin/js/jquery.js'))}}"></script>
<!-- Bootstrap 4 -->
<script src="{{asset(url('admin/js/bootstrap.bundle.js'))}}"></script>
<!-- AdminLTE App -->
<script src="{{asset(url('admin/js/adminlte.js'))}}"></script>
<!-- Skills Hub dashboard forms: row values into the edit modal, and reopening
     the modal when the server hands an edit back -->
<script src="{{asset(url('admin/js/skills-hub.js'))}}"></script>
<!-- one waiting state for every form: the buttons disable themselves and show a
     spinner while the request is on its way -->
<style>
    /* The header's tools are one row. They used to be inline boxes sitting on the
       text baseline, and a flex container's baseline is not a button's: Add New
       landed 2px below the search box and its button, so the three looked like
       three heights in one header. As flex items they line up by their boxes
       instead, flush top and bottom, with one gap between them. */
    .card-tools {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: flex-end;
        gap: .5rem;
    }

    /* the notifications panel is shared with the public site, where its two
       links carry the brand colour. In the dashboard they are ordinary links
       in a header of grey ones, so the admin variant takes the panel's own
       text colour instead: the brand stays on the mark and the unread accent,
       not on a control the reader is meant to treat as routine. */
    .notification-panel--admin .notification-panel__all,
    .notification-panel--admin .notification-panel__read-all {
        color: #374050;
    }

    /* the search box on a dashboard list: one line, and it does not push the
       add button out of the card header */
    .admin-search {
        display: inline-flex;
        align-items: center;
        gap: .5rem;
    }

    /* the field and the two buttons in this header are one height: the default
       size, the same as Add New beside them */
    .admin-search__field {
        position: relative;
        display: flex;
        align-items: center;
    }

    .admin-search__field .form-control {
        width: 15rem;
        max-width: 52vw;
        padding-inline-start: 2.2rem;
        padding-inline-end: 2.2rem;
    }

    .admin-search__icon {
        position: absolute;
        inset-inline-start: .7rem;
        color: #9AA4B2;
        font-size: .8rem;
        pointer-events: none;
    }

    /* the clear button: inside the field, at the end the text runs to, and back
       to the list's own address, which is every row again */
    .admin-search__clear {
        position: absolute;
        inset-inline-end: .35rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 1.6rem;
        height: 1.6rem;
        border-radius: 50%;
        color: #6C757D;
        font-size: .8rem;
    }

    .admin-search__clear:hover,
    .admin-search__clear:focus-visible {
        color: #374050;
        background: #EEF1F5;
        text-decoration: none;
    }

    .admin-search__clear[hidden] {
        display: none;
    }

    /* on a phone the field takes the line it is on and the two buttons share the
       next one, so nothing is squeezed into an unreadable width */
    @media (max-width: 575px) {
        .admin-search {
            width: 100%;
            margin-bottom: .5rem;
        }

        .admin-search__field {
            flex: 1 1 auto;
            min-width: 0;
        }

        .admin-search__field .form-control {
            width: 100%;
            max-width: none;
        }
    }

    /* the primary colour the settings page controls, on the dashboard's own
       primary actions and the sidebar's current page */
    .brand-link .brand-mark {
        display: block;
        max-width: 9rem;
        max-height: 1.9rem;
        width: auto;
        height: auto;
        margin: .1rem 0;
    }

    .brand-link {
        display: flex;
        align-items: center;
        min-height: 3.6rem;
    }

    .btn-primary {
        background-color: var(--brand);
        border-color: var(--brand);
    }

    .btn-primary:hover,
    .btn-primary:focus,
    .btn-primary:not(:disabled):not(.disabled):active {
        background-color: var(--brand);
        border-color: var(--brand);
        filter: brightness(.92);
    }


    /* the sign-out item is a form button, so it needs the navbar link's look:
       AdminLTE styles .nav-link on an anchor, and a bare button keeps the
       browser's own grey background and border */
    .navbar-nav .logout-form {
        display: flex;
    }

    .navbar-nav .logout-button {
        border: 0;
        background: transparent;
        font: inherit;
        text-align: inherit;
    }

    /* the answer to a row action, without a page reload */
    .row-action-toast {
        position: fixed;
        inset-inline-end: 24px;
        bottom: 24px;
        z-index: 1080;
        max-width: min(420px, calc(100vw - 32px));
        padding: 12px 18px;
        border-radius: 4px;
        font-size: 14px;
        line-height: 1.6;
        color: #FFF;
        background: #374050;
        box-shadow: 0 6px 20px rgba(0, 0, 0, .18);
        opacity: 0;
        transform: translateY(8px);
        transition: opacity .18s ease, transform .18s ease;
        pointer-events: none;
    }

    .row-action-toast.ra-shown {
        opacity: 1;
        transform: translateY(0);
    }

    .row-action-toast.ra-ok {
        background: #1F7A4D;
    }

    .row-action-toast.ra-error {
        background: #B3261E;
    }

    [data-row-action].ra-busy {
        opacity: .6;
    }

    @media (max-width: 767px) {
        .row-action-toast {
            inset-inline-end: 16px;
            bottom: 16px;
        }
    }
</style>
<script src="{{asset('js/form-busy.js')}}"></script>
<script src="{{asset('js/row-actions.js')}}"></script>
<script src="{{asset('js/image-input.js')}}"></script>
{{-- A long select becomes a dropdown with a search box in it. --}}
<script src="{{asset('js/searchable-select.js')}}"></script>
{{-- the clear button of a dashboard search shows once there is something to clear --}}
<script src="{{asset('js/admin-search.js')}}"></script>
{{-- the bell's panel: opens in place, refreshes itself, and closes on Escape or a
     click outside it --}}
<script src="{{ \App\Support\Asset::url('js/notification-menu.js') }}"></script>

<script>
    /* Any admin table that renders with no rows gets one centred empty cell.
       Runs on every dashboard page, so the index pages, the score pages and the
       questions page all behave the same without touching their blades. */
    (function () {
        var message = @json(__('admin.noData'));
        var tables = document.querySelectorAll('table.table');
        for (var i = 0; i < tables.length; i++) {
            var body = tables[i].tBodies[0];
            if (!body || body.rows.length > 0) {
                continue;
            }
            var head = tables[i].tHead;
            var cols = head && head.rows[0] ? head.rows[0].cells.length : 1;
            var cell = body.insertRow().insertCell();
            cell.colSpan = cols;
            cell.className = 'table-empty';
            cell.appendChild(document.createTextNode(message));
        }
    })();
</script>

@yield('scripts')
</body>
</html>
