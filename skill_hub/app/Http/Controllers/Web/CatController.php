<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Cat;
use App\Models\Exam;
use Illuminate\Http\Request;

class CatController extends Controller
{
    public function show($id, Request $request){
        $data['cats'] = Cat::findOrFail($id);
        $data['allCats'] = Cat::select('id','name')->active()->get();

        $data['skills'] = $data['cats']->skills()->active()->paginate(6);

        // search the skills and the exams of this category by name
        $search = trim((string) $request->get('q', ''));
        $data['search'] = $search;
        $data['skillResults'] = collect();
        $data['exams'] = collect();

        if ($search !== '') {
            $needle = $this->normalise($search);

            // the page lists the skills of the category, so a skill name printed on
            // the page has to find itself here
            $data['skillResults'] = $data['cats']->skills()
                ->active()
                ->get()
                ->filter(function ($skill) use ($needle) {
                    return mb_strpos($this->normalise($skill->name('ar')), $needle) !== false
                        || mb_strpos($this->normalise($skill->name('en')), $needle) !== false;
                })
                ->values();

            $data['exams'] = Exam::whereHas('skill', function ($query) use ($id) {
                    $query->where('cat_id', $id);
                })
                ->active()
                ->with('skill')
                ->get()
                ->filter(function ($exam) use ($needle) {
                    // both languages are searched, so a student can type either one.
                    // mb_strpos, not str_contains: this project allows PHP 7.3.
                    return mb_strpos($this->normalise($exam->name('ar')), $needle) !== false
                        || mb_strpos($this->normalise($exam->name('en')), $needle) !== false;
                })
                ->values();
        }

        return view('web.cats.show')->with($data);
    }

    /**
     * Lower case, and the Arabic letters that people type interchangeably folded
     * together, so the search is not defeated by a hamza or a taa marbuta.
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
