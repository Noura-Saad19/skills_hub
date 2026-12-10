<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Cat;
use Illuminate\Http\Request;

class CatController extends Controller
{
    public function show($id, Request $request){
        $data['cats'] = Cat::active()->findOrFail($id);
        // the sidebar lists every active category, and the count beside each one
        // comes from the same query: withCount keeps the page at one query however
        // long the list gets
        $data['allCats'] = Cat::select('id','name')->withCount('skills')->active()->get();

        $data['skills'] = $data['cats']->skills()->active()->paginate(6);

        // search the skills of this category by name
        $search = trim((string) $request->get('q', ''));
        $data['search'] = $search;
        $data['skillResults'] = collect();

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
