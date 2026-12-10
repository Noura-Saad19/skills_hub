<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\EmailVerificationNotificationSentResponse;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Controllers\EmailVerificationNotificationController as Controller;
use Throwable;

/**
 * Fortify's resend button let a refused mail server throw out of the request, so a
 * person who could not receive the verification email got a bare 500 and no way to
 * tell what happened. The failure is reported to the log and the person is sent
 * back to the page with a message they can read.
 */
class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return $request->wantsJson()
                ? new JsonResponse('', 204)
                : redirect()->intended(Fortify::redirects('email-verification'));
        }

        try {
            $request->user()->sendEmailVerificationNotification();
        } catch (Throwable $e) {
            report($e);

            $message = __('web.verificationMailFailed');

            return $request->wantsJson()
                ? response()->json(['message' => $message], 503)
                : back()->withErrors(['email' => $message]);
        }

        return app(EmailVerificationNotificationSentResponse::class);
    }
}
