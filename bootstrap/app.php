<?php

use App\Http\Middleware\CanEnterDashboard;
use App\Http\Middleware\CloseSignUpAndRecoveryInDemo;
use App\Http\Middleware\IsAdmin;
use App\Http\Middleware\IsStudent;
use App\Http\Middleware\IsSuperAdmin;
use App\Http\Middleware\Lang;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\ThrottleAuthentication;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/*
|--------------------------------------------------------------------------
| Create The Application
|--------------------------------------------------------------------------
|
| Laravel 11 builds the application from here: the routes, the middleware, the
| exception handling and the schedule all come through the calls below instead
| of the three kernel classes the earlier versions carried.
|
*/

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Every request, in this order. The demo guard comes before the request is
        // read so a visitor cannot sign up or recover a password on the demo, and
        // it has to sit in the global stack for that.
        $middleware->append(CloseSignUpAndRecoveryInDemo::class);

        // The web group carries the two the app adds to it: the throttle that
        // slows a password guess, and the security headers on every response.
        $middleware->web(append: [
            ThrottleAuthentication::class,
            SecurityHeaders::class,
        ]);

        $middleware->alias([
            'auth' => \App\Http\Middleware\Authenticate::class,
            'superadmin' => IsSuperAdmin::class,
            'admin' => IsAdmin::class,
            'student' => IsStudent::class,
            'can-enter-dashboard' => CanEnterDashboard::class,
            'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
            'lang' => Lang::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // A row that is not there is a 404, not a bug. Route model binding turns it
        // into a NotFoundHttpException that keeps the original as its previous
        // exception, and the default JSON body repeats that original's message:
        // "No query results for model [App\Models\Cat] 999999", which is internals
        // in a response. The caller gets a sentence instead.
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->expectsJson() && $e->getPrevious() instanceof ModelNotFoundException) {
                return response()->json([
                    'ok' => false,
                    'message' => __('admin.rowMissing'),
                ], 404);
            }

            return null;
        });
    })
    ->create();
