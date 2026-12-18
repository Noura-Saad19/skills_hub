@extends('admin.layout')

@section('main')
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0 text-dark">@lang('admin.notifications')</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{url('dashboard')}}">@lang('admin.home')</a></li>
                            <li class="breadcrumb-item active">@lang('admin.notifications')</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <div class="content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-10 offset-md-1 pb-3">
                        <div class="card">
                            <div class="card-header d-flex align-items-center justify-content-between">
                                <h3 class="card-title mb-0">@lang('admin.allNotifications')</h3>
                                @if ($unread > 0)
                                    <form method="post" action="{{ url('dashboard/notifications/read-all') }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-default">@lang('web.markAllRead')</button>
                                    </form>
                                @endif
                            </div>
                            <div class="card-body">
                                @include('partials.notification-list')
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('styles')
    <style>
        /* the same rows the public page draws, sized for the dashboard */
        .notification-page__list { margin: 0; padding: 0; list-style: none; }
        .notification-page__item { border-block-end: 1px solid #F2F4F7; }
        .notification-page__item:last-child { border-block-end: 0; }
        .notification-page__item.is-new { background: #FFF6EF; box-shadow: inset 3px 0 0 var(--brand); }
        [dir="rtl"] .notification-page__item.is-new { box-shadow: inset -3px 0 0 var(--brand); }
        .notification-page__link { display: flex; gap: .85rem; padding: .8rem .6rem; color: inherit; text-decoration: none; }
        .notification-page__link:hover, .notification-page__link:focus-visible { background: #F7F9FC; color: inherit; text-decoration: none; }
        .notification-page__text { min-width: 0; }
        .notification-page__notice { display: block; color: #2F3A46; font-weight: 600; }
        .notification-page__sentence { display: block; margin-top: .1rem; color: #6C7887; font-size: .88rem; }
        .notification-page__time { display: block; margin-top: .2rem; color: #98A2B0; font-size: .78rem; }
        .notification-page__empty { padding: 2rem 1rem; color: #6C7887; text-align: center; }
        .notification-page__pager { margin-top: 1rem; text-align: center; }
    </style>
@endsection
