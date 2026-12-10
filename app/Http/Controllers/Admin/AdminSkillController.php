<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cat;
use App\Models\Skill;
use Illuminate\Http\Request;
use App\Services\RasterUpload;
use Illuminate\Support\Facades\Storage;

class AdminSkillController extends Controller
{
    public function index()
    {

        $data['skills'] = Skill::orderBy('id', 'DESC')->paginate(10);
        $data['cats'] = Cat::select('id', 'name')->get();
        return view('admin.skills.index')->with($data);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name_en' => 'required|string|max:50',
            'name_ar' => 'required|string|max:50',
            'img' => 'required|image|mimes:jpg,jpeg,png,gif,webp|max:2048',
            'cat_id' => 'required|exists:cats,id',
        ]);

        if($request->hasfile('img'))
        {
            $file = $request->file('img');
            $filename = RasterUpload::store($file);
            $request->img = $filename;
        }

        Skill::create([
            'name' => json_encode([
                'en' => $request->name_en,
                'ar' => $request->name_ar,
            ]),
            'img' =>  $request->img,
            'cat_id' => $request->cat_id,
        ]);
        $request->session()->flash('msg', __('admin.rowAdded'));

        return back();
    }

    public function delete(Skill $skill, Request $request)
    {
        try {
            // the row and its image go together; a missing file is not a reason
            // to leave the row behind
            RasterUpload::delete($skill->img);
            $skill->delete();
            $msg = __('admin.rowDeleted');
        } catch (\Exception $e) {
            $msg = __('admin.cannotDelete');
        }

        $request->session()->flash('msg', $msg);

        return back();


    }


    public function update(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:skills,id',
            'name_en' => 'required|string|max:50',
            'name_ar' => 'required|string|max:50',
            'img' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:2048',
            'cat_id' => 'required|exists:cats,id',
        ]);

        $skill = Skill::findOrFail($request->id);
        $previous = $skill->img;

        if ($request->hasFile('img')) {
            // store first, delete after: a failed upload must not cost the image
            // the row is still pointing at
            $skill->img = RasterUpload::store($request->file('img'));
            RasterUpload::delete($previous);
        }

        $skill->update([
            'name' => json_encode([
                'en' => $request->name_en,
                'ar' => $request->name_ar,
            ]),
            'img' => $skill->img,
            'cat_id' => $request->cat_id,
        ]);
        $request->session()->flash('msg', __('admin.rowUpdated'));
        return back();


    }


    public function toggle(Skill $skill)
    {
        $skill->update([
            'active' => !$skill->active
        ]);
        return back();
    }
}
