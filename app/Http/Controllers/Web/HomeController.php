<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Cat;
use App\Models\Exam;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $role = $user && $user->role ? $user->role->name : null;

        return view('web.home.index', [
            // the exams a visitor can open, not eight pictures of ones that do not
            // exist: the page used to print cards whose every link was "#"
            'exams' => Exam::published()->with('skill')->orderByDesc('id')->take(8)->get(),
            // the first step of the flow: sign in, or the page this account lives on
            'startUrl' => $user === null
                ? url('login')
                : (in_array($role, ['admin', 'superadmin'], true) ? url('dashboard') : url('profile')),
            // "More courses" needs a page to go to: the first category that has any
            'moreUrl' => ($first = Cat::active()->whereHas('skills')->orderBy('id')->first())
                ? url("categories/show/{$first->id}")
                : null,
        ]);
    }

}
