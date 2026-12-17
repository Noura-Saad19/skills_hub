<?php

namespace App\Providers;

use App\Listeners\SendEmailVerificationNotification;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Registered;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        // the resend button keeps Fortify's route and middleware, but answers a
        // refused mail server with a message instead of a 500
        $this->app->bind(
            \Laravel\Fortify\Http\Controllers\EmailVerificationNotificationController::class,
            \App\Http\Controllers\Auth\EmailVerificationNotificationController::class
        );
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Paginator::useBootstrap();

        // A fresh login is proof of identity, so it counts as a password
        // confirmation for the profile page's current-password check.
        Event::listen(Login::class, function () {
            session(['auth.password_confirmed_at' => time()]);
        });

        // Laravel 11 registers the framework's own verification listener, which
        // lets a mail failure escape as a 500 with the account already saved. This
        // app has its own listener that catches the failure and reports it. The
        // swap happens once every provider has booted, because the framework adds
        // its listener during boot and would otherwise be added again after this.
        $this->app->booted(function () {
            Event::forget(Registered::class);
            Event::listen(Registered::class, SendEmailVerificationNotification::class);
        });
    }
}
