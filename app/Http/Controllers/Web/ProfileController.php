<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function index(Request $request){
        return view('web.profile.index', [
            'tokenCount' => $request->user()->tokens()->count(),
        ]);
    }
}
