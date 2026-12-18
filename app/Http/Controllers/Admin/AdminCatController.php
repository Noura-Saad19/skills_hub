<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cat;
use Illuminate\Http\Request;
use App\Notifications\CategoryPublished;
use App\Support\NotificationAudience;


class AdminCatController extends Controller
{
    public function index()
    {

        $data['cats'] = Cat::orderBy('id', 'DESC')->paginate(10);
        return view('admin.cats.index')->with($data);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name_en' => 'required|string|max:50',
            'name_ar' => 'required|string|max:50',
        ]);

        try {
            $cat = Cat::create([
                'name' => json_encode([
                    'en' => $request->name_en,
                    'ar' => $request->name_ar,
                ]),
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            // the row was refused: say that it was not saved, without the
            // database's own words about constraints and columns
            report($e);

            return back()->withInput()->with('msg', __('admin.rowNotSaved'));
        }

        // the bell: a new category is news to every student
        NotificationAudience::send(NotificationAudience::students(), new CategoryPublished($cat));

        $request->session()->flash('msg', __('admin.rowAdded'));

        return back();
    }

    public function delete(Cat $cat, Request $request)
    {
        $ok = true;

        try {
            $cat->delete();
            $msg = __('admin.rowDeleted');
        } catch (\Illuminate\Database\QueryException $e) {
            $ok = false;
            report($e);
            $msg = \App\Support\DatabaseRefusal::isStillInUse($e)
                ? __('admin.catStillHasSkills')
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
            'id' => 'required|exists:cats,id',
            'name_en' => 'required|string|max:50',
            'name_ar' => 'required|string|max:50',
        ]);

        Cat::findOrFail($request->id)->update([
            'name' => json_encode([
                'en' => $request->name_en,
                'ar' => $request->name_ar,
            ]),
        ]);
        $request->session()->flash('msg', __('admin.rowUpdated'));
        return back();


    }

    public function toggle(Cat $cat, Request $request)
    {
        $cat->update([
            'active' => !$cat->active
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => __('admin.rowToggled'),
                'active' => (bool) $cat->active,
            ]);
        }

        return back();
    }
}
