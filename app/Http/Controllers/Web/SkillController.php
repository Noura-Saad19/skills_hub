<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Skill;
use Illuminate\Http\Request;

class SkillController extends Controller
{
    public function show($id, Request $request){
        $data['skill'] = Skill::published()->findOrFail($id);

        // the page lists the exams of this skill, so the search filters that list
        $search = trim((string) $request->get('q', ''));
        $data['search'] = $search;
        $data['exams'] = $data['skill']->exams()->active()->get();

        if ($search !== '') {
            $needle = $this->normalise($search);

            $data['exams'] = $data['skill']->exams()->active()->get()
                ->filter(function ($exam) use ($needle) {
                    // both languages are searched, so a student can type either one.
                    // mb_strpos, not str_contains: this project allows PHP 7.3.
                    return mb_strpos($this->normalise($exam->name('ar')), $needle) !== false
                        || mb_strpos($this->normalise($exam->name('en')), $needle) !== false;
                })
                ->values();
        }

        return view('web.skills.show')->with($data);
    }

    /**
     * Same folding as CatController: lower case, and the Arabic letters people
     * type interchangeably, so a hamza or a taa marbuta does not defeat the search.
     */
    protected function normalise($text)
    {
        $text = mb_strtolower((string) $text, 'UTF-8');

        return str_replace(
            ['أ', 'إ', 'آ', 'ى', 'ة', 'ـ'],
            ['ا', 'ا', 'ا', 'ي', 'ه', ''],
            $text
        );
    }
}
