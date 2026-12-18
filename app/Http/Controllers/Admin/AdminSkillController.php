<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cat;
use App\Models\Skill;
use Illuminate\Http\Request;
use App\Services\RasterUpload;
use Illuminate\Support\Facades\Storage;
use App\Notifications\SkillPublished;
use App\Support\NotificationAudience;

class AdminSkillController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->get('q', ''));

        $skills = Skill::select('id', 'name', 'img', 'cat_id', 'active');

        if ($search !== '') {
            // The name column holds both languages, so one LIKE finds a skill by
            // either of its names. The Arabic one is stored JSON-escaped
            // (\u062c...), which a plain LIKE on Arabic text never matches, so the
            // escaped form of the term is searched as well.
            $plain = '%'.$search.'%';
            $escaped = '%'.trim(json_encode($search), '"').'%';

            $skills->where(function ($query) use ($plain, $escaped) {
                $query->where('name', 'like', $plain)->orWhere('name', 'like', $escaped);
            });
        }

        $data['skills'] = $skills->orderBy('id', 'DESC')->paginate(10)->withQueryString();
        $data['cats'] = Cat::select('id', 'name')->get();
        $data['search'] = $search;
        return view('admin.skills.index')->with($data);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name_en' => 'required|string|max:50',
            'name_ar' => 'required|string|max:50',
            'img' => 'required|image|mimes:jpg,jpeg,png,gif,webp|max:'.RasterUpload::MAX_KILOBYTES,
            'cat_id' => 'required|exists:cats,id',
        ]);

        if($request->hasfile('img'))
        {
            $file = $request->file('img');
            $filename = RasterUpload::store($file);
            $request->img = $filename;
        }

        try {
            $skill = Skill::create([
                'name' => json_encode([
                    'en' => $request->name_en,
                    'ar' => $request->name_ar,
                ]),
                'img' =>  $request->img,
                'cat_id' => $request->cat_id,
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            // the database refused the row: say that it was not saved, without
            // the database's own words about constraints and columns
            report($e);

            return back()->withInput()->with('msg', __('admin.rowNotSaved'));
        }

        // the bell: a new skill is news to every student
        NotificationAudience::send(NotificationAudience::students(), new SkillPublished($skill));

        $request->session()->flash('msg', __('admin.rowAdded'));

        return back();
    }

    public function delete(Skill $skill, Request $request)
    {
        $ok = true;

        try {
            // the row and its image go together; a missing file is not a reason
            // to leave the row behind
            RasterUpload::delete($skill->img);
            $skill->delete();
            $msg = __('admin.rowDeleted');
        } catch (\Illuminate\Database\QueryException $e) {
            // a skill that still has exams says so in words a person can act on
            $ok = false;
            report($e);
            $msg = \App\Support\DatabaseRefusal::isStillInUse($e)
                ? __('admin.skillStillHasExams')
                : __('admin.rowNotDeleted');
        } catch (\Exception $e) {
            $ok = false;
            report($e);
            $msg = __('admin.rowNotDeleted');
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => $ok, 'message' => $msg]);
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
            'img' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:'.RasterUpload::MAX_KILOBYTES,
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


    public function toggle(Skill $skill, Request $request)
    {
        $skill->update([
            'active' => !$skill->active
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => __('admin.rowToggled'),
                'active' => (bool) $skill->active,
            ]);
        }

        return back();
    }
}
