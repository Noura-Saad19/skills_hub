<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CatResource;
use App\Models\Cat;
use Illuminate\Http\Request;

class CatController extends Controller
{
    public function index()
    {
        return CatResource::collection(Cat::active()->get());
    }

    public function show($id){
       $cat= Cat::active()->with(['skills' => fn ($skills) => $skills->active()])->findOrFail($id);
        return new CatResource($cat);
    }

}
