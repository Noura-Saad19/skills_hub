<?php

namespace App\Http\Controllers\Admin;

use App\Events\ExamAddedEvent;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Question;
use App\Models\Skill;
use Dflydev\DotAccessData\Data;
use Illuminate\Http\Request;
use App\Services\RasterUpload;
use App\Notifications\ExamPublished;
use App\Support\NotificationAudience;

class AdminExamController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->get('q', ''));

        $exams = Exam::select('id', 'name', 'skill_id', 'img', 'question_no', 'active');

        if ($search !== '') {
            // the name column holds both languages, so one LIKE finds an exam by
            // either of its names. The Arabic one is stored JSON-escaped, so the
            // escaped form of the term is searched as well
            $plain = '%'.$search.'%';
            $escaped = '%'.trim(json_encode($search), '"').'%';

            $exams->where(function ($query) use ($plain, $escaped) {
                $query->where('name', 'like', $plain)->orWhere('name', 'like', $escaped);
            });
        }

        $data['exams'] = $exams->orderBy('id', 'DESC')->paginate(10)->withQueryString();
        $data['search'] = $search;

        return view('admin.exams.index')->with($data);
    }

    public function show(Exam $exam)
    {
        $data['exams'] = $exam;
        return view('admin.exams.show')->with($data);
    }

    public function showQuestions(Exam $exam)
    {
        $data['exams'] = $exam;
        return view('admin.exams.showQusetions')->with($data);
    }

    public function create()
    {
        $data['skills'] = Skill::select('id', 'name')->get();
        return view('admin.exams.create')->with($data);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name_en' => 'required|string|max:50',
            'name_ar' => 'required|string|max:50',
            'img' => 'required|image|mimes:jpg,jpeg,png,gif,webp|max:'.RasterUpload::MAX_KILOBYTES,
            'skill_id' => 'required|exists:skills,id',
            'desc_en' => 'required|string|max:5000',
            'desc_ar' => 'required|string|max:5000',
            'questions_no' => 'required|integer|min:1',
            'difficulty' => 'required|integer|min:1|max:5',
            'duration_mins' => 'required|integer|min:1',
            'attempts_allowed' => 'required|integer|min:1|max:10',
            'passing_score' => 'required|integer|min:0|max:100',
            'lock_after_pass' => 'sometimes|filled|boolean',

        ]);

        if ($request->hasfile('img')) {
            $file = $request->file('img');
            $filename = \App\Services\RasterUpload::store($file);
            $request->img = $filename;
        }
//        dd($request->questions_no);
        $exam = Exam::create([
            'name' => json_encode([
                'en' => $request->name_en,
                'ar' => $request->name_ar,
            ]),
            'img' => $request->img,
            'skill_id' => $request->skill_id,
            'question_no' => $request->questions_no,
            'difficulty' => $request->difficulty,
            'duration_mins' => $request->duration_mins,
            'attempts_allowed' => $request->input('attempts_allowed', 1),
            'passing_score' => $request->input('passing_score', 60),
            'lock_after_pass' => $request->boolean('lock_after_pass', true),
            'desc' => json_encode([
                'en' => $request->desc_en,
                'ar' => $request->desc_ar,
            ]),

            'active' => 0,
        ]);
        $request->session()->flash('prev', "exam/$exam->id");
        return redirect(url("dashboard/exams/create-questions/{$exam->id}"));
    }

    public function createQuestions(Exam $exam, Request $request)
    {
        if (session('prev') !== "exam/$exam->id" and session('current') !== "exam/$exam->id") {
            return redirect(url("dashboard/exams"));
        }
        $data['exam_id'] = $exam->id;
        $data['questions_no'] = $exam->question_no;

        return view('admin.exams.create-questions')->with($data);
    }

    public function storeQuestions(Exam $exam, Request $request)

    {
        $request->session()->flash('current', "exam/$exam->id");


//dd($request->all());
        $e = $request->validate([
            'titles' => 'required|array',
            'titles.*' => 'required|string|max:500',
            'right_ans' => 'required|array',
            'right_ans.*' => 'required|in:1,2,3,4',
            'options_1s' => 'required|array',
            'options_1s.*' => 'required|string|max:255',
            'options_2s' => 'required|array',
            'options_2s.*' => 'required|string|max:255',
            'options_3s' => 'required|array',
            'options_3s.*' => 'required|string|max:255',
            'options_4s' => 'required|array',
            'options_4s.*' => 'required|string|max:255',
        ]);

        for ($i = 0; $i < $exam->question_no; $i++) {
            Question::create([
                'exam_id' => $exam->id,
                'title' => $request->titles[$i],
                'right_ans' => $request->right_ans[$i],
                'option_1' => $request->options_1s[$i],
                'option_2' => $request->options_2s[$i],
                'option_3' => $request->options_3s[$i],
                'option_4' => $request->options_4s[$i],
            ]);

        }
        $exam->update([
            'active' => 1,
        ]);
        event(new ExamAddedEvent($exam));

        // the bell: every student who can sit it is told the exam exists, once the
        // row and its questions are really there
        NotificationAudience::send(NotificationAudience::students(), new ExamPublished($exam));
        return redirect(url("dashboard/exams"));

    }

    public function edit(Exam $exam)
    {
        $data['skills'] = Skill::select('id', 'name')->get();
        $data['exam'] = $exam;
        return view('admin.exams.edit')->with($data);
    }

    public function update(Exam $exam, Request $request)
    {

        $request->validate([
            'name_en' => 'required|string|max:50',
            'name_ar' => 'required|string|max:50',
            'img' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:'.RasterUpload::MAX_KILOBYTES,
            'skill_id' => 'required|exists:skills,id',
            'desc_en' => 'required|string|max:5000',
            'desc_ar' => 'required|string|max:5000',
            'difficulty' => 'required|integer|min:1|max:5',
            'duration_mins' => 'required|integer|min:1',
            'attempts_allowed' => 'nullable|integer|min:1|max:10',
            'passing_score' => 'nullable|integer|min:0|max:100',
            'lock_after_pass' => 'sometimes|filled|boolean',

        ]);

//
        $ex = Exam::findOrFail($exam->id);
        $path = $ex->img;
//        dd($path);

        if ($request->hasFile('img')) {
            // store first, delete after: a failed upload must not cost the image
            // the row is still pointing at
            $ex->img = RasterUpload::store($request->file('img'));
            RasterUpload::delete($path);
        }

//        dd($ex->img , $filename,$file);

//        $ex = Exam::findOrFail($request->id);
//        $path = $ex->img;
//        if ($request->hasFile('img')) {
//            $destination = 'uploads/'.$path;
//            if(File::exists($destination))
//            {
//                File::delete($destination);
//            }
//            $file = $request->file('img');
//            $extension = $file->getClientOriginalExtension();
//            $filename = time().'.'.$extension;
//            $file->move('uploads/', $filename);
//            $request->img = $filename;
//
//        } else {
//            $request->img = $path;
//        }

//       dd($request->all());
        $exam->update([
            'name' => json_encode([
                'en' => $request->name_en,
                'ar' => $request->name_ar,
            ]),
            'img' => $ex->img,
            'skill_id' => $request->skill_id,
            'difficulty' => $request->difficulty,
            'duration_mins' => $request->duration_mins,
            'attempts_allowed' => $request->input('attempts_allowed', $exam->attempts_allowed),
            'passing_score' => $request->input('passing_score', $exam->passing_score),
            'lock_after_pass' => $request->boolean('lock_after_pass', $exam->lock_after_pass),
            'desc' => json_encode([
                'en' => $request->desc_en,
                'ar' => $request->desc_ar,
            ]),
            // editing an exam leaves its visibility alone. It used to write
            // active = 0 here, so saving the form took a live exam out of the
            // catalogue and away from the students already taking it; turning an
            // exam on and off is the toggle on the exams list, not this form.
        ]);
        $request->session()->flash('msg', __('admin.rowUpdated'));
        return redirect(url("dashboard/exams/show/$exam->id"));
    }


    public function editQuestions(Exam $exam, Question $question)
    {

        $data['exam'] = $exam;
        abort_unless((int) $question->exam_id === (int) $exam->id, 404);
        $data['ques'] = $question;

        return view('admin.exams.editQuestions')->with($data);
    }

    public function updateQuestions(Exam $exam, Question $question, Request $request)

    {
        abort_unless((int) $question->exam_id === (int) $exam->id, 404);
        $data = $request->validate([
            'title' => 'required|string|max:500',
            'right_ans' => 'required|in:1,2,3,4',
            'option_1' => 'required|string|max:255',
            'option_2' => 'required|string|max:255',
            'option_3' => 'required|string|max:255',
            'option_4' => 'required|string|max:255',
        ]);
        $question->update($data);
        return redirect(url("dashboard/exams/show-questions/$exam->id"));
    }

    public function delete(Exam $exam, Request $request)
    {
        $ok = true;

        // an exam that students have already sat must not be deleted
        try {
            // the image went with the exam: this block used to be commented out,
            // so deleting an exam left its picture behind for good
            RasterUpload::delete($exam->img);
            $exam->questions()->delete();
            $exam->delete();
            $msg = __('admin.rowDeleted');
        } catch (\Illuminate\Database\QueryException $e) {
            // the database refused it, and its own message names the constraint
            // and the table: the admin gets the reason in words, and the rest
            // goes to the log
            $ok = false;
            report($e);
            $msg = \App\Support\DatabaseRefusal::isStillInUse($e)
                ? __('admin.examStillHasAttempts')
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

    public function toggle(Exam $exam, Request $request)
    {
        // an exam whose questions do not add up yet cannot go live, and the row
        // has to say so instead of quietly doing nothing
        if ($exam->question_no != $exam->questions()->count()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => __('admin.toggleBlocked'),
                ]);
            }

            return back();
        }

        $exam->update([
            'active' => !$exam->active
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => __('admin.rowToggled'),
                'active' => (bool) $exam->active,
            ]);
        }

        return back();
    }

}
