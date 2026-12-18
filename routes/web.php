<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// every route that renders a page, or flashes a translated message, needs the
// locale set before it runs: the lang middleware reads the session and sets it,
// and without it the locale stays at the config default (en)
Route::middleware('lang')->group(function () {
    Route::get('/', [\App\Http\Controllers\Web\HomeController::class, 'index']);
    // an id is a number. MySQL casts "1x" to 1 and answers with the first row, so
    // /skills/show/1x used to show skill 1; the constraint makes it a 404.
    Route::get('/categories/show/{id}', [\App\Http\Controllers\Web\CatController::class, 'show'])->whereNumber('id');
    Route::get('/skills/show/{id}', [\App\Http\Controllers\Web\SkillController::class, 'show'])->whereNumber('id');
    Route::get('/exams/show/{id}', [\App\Http\Controllers\Web\ExamController::class, 'show'])->whereNumber('id');
    Route::get('/exams/questions/{id}', [\App\Http\Controllers\Web\ExamController::class, 'questions'])->whereNumber('id')->middleware(['auth', 'verified', 'student']);

    // the result page was outside this group, so it was drawn in English even on
    // an Arabic site. start and submit are here for the same reason: they flash
    // translated messages.
    Route::post('/exams/start/{id}', [\App\Http\Controllers\Web\ExamController::class, 'start'])->middleware(['auth', 'verified', 'student']);
    Route::post('/exams/submit/{id}', [\App\Http\Controllers\Web\ExamController::class, 'submit'])->middleware(['auth', 'verified', 'student']);
    Route::post('/exams/answer/{id}', [\App\Http\Controllers\Web\ExamController::class, 'saveAnswer'])->middleware(['auth', 'verified', 'student']);
    Route::get('/exams/result/{id}', [\App\Http\Controllers\Web\ExamController::class, 'result'])->middleware(['auth', 'verified', 'student']);

    Route::get('/contact', [\App\Http\Controllers\Web\ContactController::class, 'index']);
    Route::post('/contact/message/send', [\App\Http\Controllers\Web\ContactController::class, 'send'])->middleware('throttle:5,1');

    Route::get('/profile', [\App\Http\Controllers\Web\ProfileController::class, 'index'])->middleware(['auth', 'verified', 'student']);

    // the student's own contact messages and the admin answers to them
    Route::get('/profile/messages', [\App\Http\Controllers\Web\MessageController::class, 'index'])
        ->middleware(['auth', 'verified', 'student']);

    // a student changes their own password here: the same shared rule as every
    // other entry point, and the current password has to be given first
    Route::post('/profile/update-password', [\App\Http\Controllers\Web\ProfileController::class, 'updatePassword'])
        ->middleware(['auth', 'verified', 'student']);

    // the reader's own notices: the page, the panel's feed, marking them all read
    // and opening one. Every query starts from the signed-in reader's relation,
    // so nothing here can be pointed at somebody else.
    Route::get('/notifications', [\App\Http\Controllers\Web\NotificationController::class, 'index'])
        ->middleware(['auth', 'verified']);
    Route::get('/notifications/feed', [\App\Http\Controllers\Web\NotificationController::class, 'feed'])
        ->middleware(['auth', 'verified']);
    Route::post('/notifications/read-all', [\App\Http\Controllers\Web\NotificationController::class, 'readAll'])
        ->middleware(['auth', 'verified']);
    Route::get('/notifications/open/{id}', [\App\Http\Controllers\Web\NotificationController::class, 'open'])
        ->middleware(['auth', 'verified']);

    // every API token this account holds, cut off at once. No role in the
    // middleware: a student and an admin both reach it from their own profile.
    Route::post('/profile/tokens/revoke', [\App\Http\Controllers\Web\ApiTokenController::class, 'destroy'])
        ->middleware(['auth', 'verified']);

});


Route::get('/lang/set/{lang}', [\App\Http\Controllers\Web\LangController::class, 'set']);

// One-click sign-in for the demo accounts, so a visitor can try the student or
// the admin side without a password. DemoLoginController answers 404 unless
// DEMO_MODE is on.
Route::post('/demo/login/{role}', [\App\Http\Controllers\Auth\DemoLoginController::class, 'login'])
    ->name('demo.login');

// the dashboard is part of the same site: without lang the admin pages stayed in
// English (and LTR) while the public pages were Arabic
Route::prefix('dashboard')->middleware(['lang', 'auth', 'verified', 'can-enter-dashboard'])->group(function () {

    Route::get('/', [\App\Http\Controllers\Admin\AdminHomeController::class, 'index']);

    Route::get('/profile', [\App\Http\Controllers\Admin\AdminProfileController::class, 'index']);
    Route::post('/profile/update-info', [\App\Http\Controllers\Admin\AdminProfileController::class, 'updateInfo']);
    Route::post('/profile/update-password', [\App\Http\Controllers\Admin\AdminProfileController::class, 'updatePassword']);
    Route::get('/categories', [\App\Http\Controllers\Admin\AdminCatController::class, 'index']);
    Route::post('/categories/store', [\App\Http\Controllers\Admin\AdminCatController::class, 'store']);
    Route::post('/categories/delete/{cat}', [\App\Http\Controllers\Admin\AdminCatController::class, 'delete']);
    Route::post('/categories/update', [\App\Http\Controllers\Admin\AdminCatController::class, 'update']);
    Route::post('/categories/toggle/{cat}', [\App\Http\Controllers\Admin\AdminCatController::class, 'toggle']);


    Route::get('/skills', [\App\Http\Controllers\Admin\AdminSkillController::class, 'index']);
    Route::post('/skills/store', [\App\Http\Controllers\Admin\AdminSkillController::class, 'store']);
    Route::post('/skills/delete/{skill}', [\App\Http\Controllers\Admin\AdminSkillController::class, 'delete']);
    Route::post('/skills/update', [\App\Http\Controllers\Admin\AdminSkillController::class, 'update']);
    Route::post('/skills/toggle/{skill}', [\App\Http\Controllers\Admin\AdminSkillController::class, 'toggle']);


    Route::get('/exams', [\App\Http\Controllers\Admin\AdminExamController::class, 'index']);
    Route::get('/exams/show/{exam}', [\App\Http\Controllers\Admin\AdminExamController::class, 'show']);
    Route::get('/exams/show-questions/{exam}', [\App\Http\Controllers\Admin\AdminExamController::class, 'showQuestions']);
    Route::get('/exams/create', [\App\Http\Controllers\Admin\AdminExamController::class, 'create']);
    Route::post('/exams/store', [\App\Http\Controllers\Admin\AdminExamController::class, 'store']);
    Route::get('/exams/create-questions/{exam}', [\App\Http\Controllers\Admin\AdminExamController::class, 'createQuestions']);
    Route::post('/exams/store-questions/{exam}', [\App\Http\Controllers\Admin\AdminExamController::class, 'storeQuestions']);
    Route::get('/exams/edit/{exam}', [\App\Http\Controllers\Admin\AdminExamController::class, 'edit']);

    Route::post('/exams/update/{exam}', [\App\Http\Controllers\Admin\AdminExamController::class, 'update']);

    Route::get('/exams/edit-questions/{exam}/{question}', [\App\Http\Controllers\Admin\AdminExamController::class, 'editQuestions']);
    Route::post('/exams/update-questions/{exam}/{question}', [\App\Http\Controllers\Admin\AdminExamController::class, 'updateQuestions']);


    Route::post('/exams/delete/{exam}', [\App\Http\Controllers\Admin\AdminExamController::class, 'delete']);
    Route::post('/exams/update', [\App\Http\Controllers\Admin\AdminExamController::class, 'update']);
    Route::post('/exams/toggle/{exam}', [\App\Http\Controllers\Admin\AdminExamController::class, 'toggle']);

    Route::get('/students', [\App\Http\Controllers\Admin\AdminStudentController::class, 'index']);
    Route::get('/students/show-scores/{id}', [\App\Http\Controllers\Admin\AdminStudentController::class, 'showScores']);

    Route::post('/students/open-exam/{studentId}/{examId}', [\App\Http\Controllers\Admin\AdminStudentController::class, 'openExam']);
    Route::post('/students/close-exam/{studentId}/{examId}', [\App\Http\Controllers\Admin\AdminStudentController::class, 'closeExam']);


    Route::middleware('superadmin')->group(function () {
        Route::get('/admins', [\App\Http\Controllers\Admin\AdminController::class, 'index']);
        Route::get('/admins/create', [\App\Http\Controllers\Admin\AdminController::class, 'create']);
        Route::post('/admins/store', [\App\Http\Controllers\Admin\AdminController::class, 'store']);
        Route::post('/admins/promote/{id}', [\App\Http\Controllers\Admin\AdminController::class, 'promote']);
        Route::post('/admins/demote/{id}', [\App\Http\Controllers\Admin\AdminController::class, 'demote']);
        Route::post('/admins/delete/{user}', [\App\Http\Controllers\Admin\AdminController::class, 'delete']);

    });

    Route::get('/messages', [\App\Http\Controllers\Admin\MessageController::class, 'index']);
    Route::get('/messages/show/{message}', [\App\Http\Controllers\Admin\MessageController::class, 'show']);
    Route::post('/messages/response/{message}', [\App\Http\Controllers\Admin\MessageController::class, 'response']);

    // the site's own settings: its name, its two marks, its colour and the
    // contact details its footer and contact page print. An admin may change
    // them; a student never reaches the dashboard at all.
    Route::get('/notifications', [\App\Http\Controllers\Admin\NotificationController::class, 'index']);
    Route::get('/notifications/feed', [\App\Http\Controllers\Admin\NotificationController::class, 'feed']);
    Route::post('/notifications/read-all', [\App\Http\Controllers\Admin\NotificationController::class, 'readAll']);
    Route::get('/notifications/open/{id}', [\App\Http\Controllers\Admin\NotificationController::class, 'open']);

    Route::get('/settings', [\App\Http\Controllers\Admin\SettingsController::class, 'edit']);
    Route::post('/settings/update', [\App\Http\Controllers\Admin\SettingsController::class, 'update']);




});

// A URL that matches no route used to run no route middleware at all, so the
// session was never started for it: the 404 page could not tell a signed-in
// visitor from a guest, and offered SIGN IN to someone already signed in. A
// fallback route runs the web stack, so the page knows who is looking at it.
//
// It sits outside the lang group and chooses the language itself, the way the
// page always did: a choice already made in the session, else the browser's
// Accept-Language, else English.
Route::fallback(function (\Illuminate\Http\Request $request) {
    foreach (\Illuminate\Support\Facades\Route::getRoutes() as $route) {
        // this route matches everything, so it is not evidence of anything
        if ($route->uri() === '{fallbackPlaceholder}') {
            continue;
        }

        // the URL exists under another method, which is a 405 and not a missing
        // page: the fallback only takes the addresses nothing answers at all
        if ($route->matches($request, false)) {
            abort(405);
        }
    }

    $lang = $request->session()->has('lang')
        ? $request->session()->get('lang')
        : \App\Support\AcceptLanguage::pick($request->header('Accept-Language'));

    app()->setLocale($lang);
    \Carbon\Carbon::setLocale($lang);

    return response()->view('errors.404', [], 404);
});
