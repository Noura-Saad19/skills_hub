<?php

namespace App\Exceptions;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        // A row that is not there is a 404, not a bug. Route model binding turns
        // it into a NotFoundHttpException that keeps the original as its previous
        // exception, and the default JSON body repeats that original's message:
        // "No query results for model [App\Models\Cat] 999999", which is internals
        // in a response. The caller gets a sentence instead.
        $this->renderable(function (NotFoundHttpException $e, $request) {
            if ($request->expectsJson() && $e->getPrevious() instanceof ModelNotFoundException) {
                return response()->json([
                    'ok' => false,
                    'message' => __('admin.rowMissing'),
                ], 404);
            }

            return null;
        });
    }
}
