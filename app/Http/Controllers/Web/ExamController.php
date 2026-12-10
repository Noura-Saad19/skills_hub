<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Services\ExamAttempts;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;

class ExamController extends Controller
{
    public function start($id, Request $request, ExamAttempts $attempts)
    {
        $state = $attempts->start($request->user(), Exam::published()->findOrFail($id));
        if ($state['state'] === 'open') {
            return redirect(url("exams/questions/$id"));
        }

        // the exam page reads the attempt itself and says why it cannot start,
        // so a refused start carries no message of its own: one page, one answer
        return redirect(url("exams/show/$id"));
    }

    public function show($id, Request $request, ExamAttempts $attempts)
    {
        $exam = Exam::published()->findOrFail($id);
        $student = $request->user()?->role?->name === 'student' ? $request->user() : null;
        // the page decides the real state before it draws anything: an attempt
        // that ran out of time is closed here, so the message and the button
        // cannot disagree
        $state = $student === null
            ? ['state' => 'ready', 'can_start' => true]
            : $attempts->page($student, $exam);

        return view('web.exams.show', [
            'exam' => $exam,
            'attemptState' => $state['state'],
            'canViewStartBtn' => $state['can_start'],
        ]);
    }

    public function questions($id, Request $request, ExamAttempts $attempts)
    {
        $exam = Exam::published()->findOrFail($id);
        $state = $attempts->inspect($request->user(), $exam);
        if ($state['state'] !== 'open') {
            return redirect(url("exams/show/$id"));
        }
        return view('web.exams.questions', [
            'exam' => $exam,
            'remainingSeconds' => $state['remaining'],
            // what the student picked before they left the page, if anything
            'savedAnswers' => $attempts->savedAnswers($request->user(), $exam),
        ]);
    }

    /**
     * Keep one answer as soon as it is picked.
     *
     * The questions page sends this in the background for every choice, so a
     * dropped connection or a closed tab does not throw the work away. It only
     * records the choice: nothing is graded here, and the submitted form is
     * still what the score comes from.
     */
    public function saveAnswer($id, Request $request, ExamAttempts $attempts)
    {
        $exam = Exam::published()->findOrFail($id);
        $data = $request->validate([
            'question_id' => 'required|integer',
            'choice' => 'required|integer|in:1,2,3,4',
        ]);
        abort_unless($exam->questions()->whereKey($data['question_id'])->exists(), 404);

        $result = $attempts->saveAnswers(
            $request->user(),
            $exam,
            [(int) $data['question_id'] => (int) $data['choice']]
        );

        if ($result['state'] !== 'open') {
            return response()->json([
                'ok' => false,
                'saved' => 0,
                'message' => $result['state'] === 'expired' ? __('web.examTimeEnded') : __('web.examAttemptClosed'),
            ], 409);
        }

        return response()->json(['ok' => true, 'saved' => $result['saved']]);
    }

    public function submit($id, Request $request, ExamAttempts $attempts)
    {
        $exam = Exam::published()->findOrFail($id);
        $data = $request->validate(['answers' => 'required|array|max:255', 'answers.*' => 'required|in:1,2,3,4']);
        $result = $attempts->grade($request->user(), $exam, $data['answers'], true);
        if ($result['state'] !== 'submitted') {
            return redirect(url("exams/show/$id"));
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
            return redirect(url("exams/show/$id"));
        }
        $summary = $request->session()->get('exam_summary.'.$request->user()->id.'.'.$id, []);
        $summary = is_array($summary) ? $summary : [];
        // Keep the original same-session review, but never reuse it for a later attempt.
        if (($state['review_id'] ?? null) === null || ($summary['review_id'] ?? null) !== $state['review_id']) {
            $summary = [];
        }
        // the review is read item by item by the page, so its shape is checked
        // here rather than trusted: see keptReview()
        $review = $this->keptReview($summary['review'] ?? null);

        return view('web.exams.result', [
            'exam' => $exam,
            'result' => $state + Arr::except($summary, ['review']) + [
                'correct' => null, 'wrong' => null, 'unanswered' => null,
                'total' => $exam->questions()->count(), 'review' => $review,
            ],
        ]);
    }

    /**
     * The review the session kept at submit time, in the shape this page reads,
     * or null when there is nothing usable.
     *
     * A session outlives the code that wrote it. The review used to be kept as
     * title, an option list, the chosen number and the right number; it is now
     * title, the chosen option's text and a verdict, because the page must not
     * carry the answer key. A summary written by the older code sits in a real
     * session across a deploy, its review_id still matches the attempt, and the
     * page then read a key that was never there: an exam result answered with a
     * 500 on line 253 of the view.
     *
     * So an item has to carry all three keys in their current types, and a
     * summary that does not is dropped whole rather than shown half-empty. The
     * page then shows the score and the time alone, which is exactly what a
     * brand new session shows.
     */
    private function keptReview($review): ?array
    {
        if (! is_array($review) || $review === []) {
            return null;
        }

        $kept = [];
        foreach ($review as $item) {
            // a skipped question keeps chosen as null, which ?? would turn into
            // false and read as a broken item
            $chosen = is_array($item) && array_key_exists('chosen', $item) ? $item['chosen'] : false;
            if (! is_array($item)
                || ! array_key_exists('title', $item)
                || ! array_key_exists('correct', $item)
                || ! (is_string($chosen) || $chosen === null)) {
                return null;
            }
            $kept[] = [
                'title' => (string) $item['title'],
                'chosen' => $chosen === null ? null : (string) $chosen,
                'correct' => (bool) $item['correct'],
            ];
        }

        return $kept;
    }
}
