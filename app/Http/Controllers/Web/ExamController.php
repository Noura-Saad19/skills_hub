<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Services\ExamAttempts;
use Illuminate\Http\Request;

class ExamController extends Controller
{
    public function start($id, Request $request, ExamAttempts $attempts)
    {
        $state = $attempts->start($request->user(), Exam::published()->findOrFail($id));
        if ($state['state'] === 'open') {
            return redirect(url("exams/questions/$id"));
        }

        $message = [
            'submitted' => 'web.examAlreadySubmitted',
            'closed' => 'web.examAttemptClosed',
            'expired' => 'web.examTimeEnded',
        ][$state['state']] ?? 'web.examAttemptClosed';

        return redirect(url("exams/show/$id"))->withErrors([__($message)]);
    }

    public function show($id, Request $request)
    {
        $exam = Exam::published()->findOrFail($id);
        $row = $request->user()?->role?->name === 'student'
            ? $request->user()->exams()->where('exam_id', $id)->first()
            : null;
        return view('web.exams.show', [
            'exam' => $exam,
            'canViewStartBtn' => $row === null || $row->pivot->status === 'opened',
        ]);
    }

    public function questions($id, Request $request, ExamAttempts $attempts)
    {
        $exam = Exam::published()->findOrFail($id);
        $state = $attempts->inspect($request->user(), $exam);
        if ($state['state'] !== 'open') {
            return redirect(url("exams/show/$id"))->withErrors([__('web.examExpired')]);
        }
        return view('web.exams.questions', ['exam' => $exam, 'remainingSeconds' => $state['remaining']]);
    }

    public function submit($id, Request $request, ExamAttempts $attempts)
    {
        $exam = Exam::published()->findOrFail($id);
        $data = $request->validate(['answers' => 'required|array|max:255', 'answers.*' => 'required|in:1,2,3,4']);
        $result = $attempts->grade($request->user(), $exam, $data['answers'], true);
        if ($result['state'] !== 'submitted') {
            return redirect(url("exams/show/$id"))->withErrors([__('web.examExpired')]);
        }
        if (isset($result['total'])) {
            $request->session()->put('exam_summary.'.$request->user()->id.'.'.$id, $result);
        }
        return redirect(url("exams/result/$id"));
    }

    public function result($id, Request $request, ExamAttempts $attempts)
    {
        $exam = Exam::published()->findOrFail($id);
        $state = $attempts->inspect($request->user(), $exam);
        if ($state['state'] !== 'submitted') {
            $request->session()->forget('exam_summary.'.$request->user()->id.'.'.$id);
            return redirect(url("exams/show/$id"))->withErrors([__('web.examNotSubmitted')]);
        }
        $summary = $request->session()->get('exam_summary.'.$request->user()->id.'.'.$id, []);
        // Keep the original same-session review, but never reuse it for a later attempt.
        if (($state['review_id'] ?? null) === null || ($summary['review_id'] ?? null) !== $state['review_id']) {
            $summary = [];
        }
        return view('web.exams.result', [
            'exam' => $exam,
            'result' => $state + $summary + [
                'correct' => null, 'wrong' => null, 'unanswered' => null,
                'total' => $exam->questions()->count(), 'review' => null,
            ],
        ]);
    }
}
