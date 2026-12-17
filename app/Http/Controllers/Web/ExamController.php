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
            'retakeLocked' => $state['retake_locked'] ?? false,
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

        // What the attempt is doing is read before the form is judged. A tab left
        // open past a submit, past the clock or past a reset posts a form the rules
        // can refuse, and "the answers field is required" is a sentence about the
        // form when the truth is about the attempt: it can no longer be graded, and
        // the person is owed that sentence instead.
        $state = $attempts->inspect($request->user(), $exam);
        if (! in_array($state['state'], ['open', 'expired'], true)) {
            return $this->refuseSubmit($state, $exam, $id);
        }

        $data = $request->validate(['answers' => 'required|array|max:255', 'answers.*' => 'required|in:1,2,3,4']);
        $result = $attempts->grade($request->user(), $exam, $data['answers'], true);

        // The clock ran out before the form arrived. The answers that were saved
        // have been graded, so the student gets that result rather than a page
        // that only says the attempt is over.
        if ($result['state'] === 'expired' && isset($result['score'])) {
            return redirect(url("exams/result/$id"));
        }

        // A second tab, or a second click on a slow connection: the attempt was
        // already handed in, nothing was graded again, and the student is told so
        // rather than left to wonder which answers the score came from.
        if ($result['state'] === 'submitted' && empty($result['graded'])) {
            return redirect(url("exams/result/$id"))->with('exam_notice', __('web.examAlreadySubmitted'));
        }

        // A refused attempt can no longer open its questions. Go straight to
        // the page that can show the reason before the flash message is lost.
        if ($result['state'] !== 'submitted') {
            return redirect(url("exams/show/$id"))
                ->with('exam_refused', __('web.examRefused'.$this->refusalKey($result, $exam)));
        }
        // nothing is kept in the session: the graded attempt carries its own review
        return redirect(url("exams/result/$id"));
    }

    /**
     * Answer a form that arrived after the attempt stopped taking answers.
     *
     * The same two sentences the form path already used, reached before the rules
     * look at the form: a handed-in attempt goes to the page that holds its score
     * and says it was already submitted, and anything else goes to the exam page
     * with the reason it can no longer be graded.
     */
    private function refuseSubmit(array $state, Exam $exam, $id)
    {
        if ($state['state'] === 'submitted') {
            return redirect(url("exams/result/$id"))->with('exam_notice', __('web.examAlreadySubmitted'));
        }

        return redirect(url("exams/show/$id"))
            ->with('exam_refused', __('web.examRefused'.$this->refusalKey($state, $exam)));
    }

    private function refusalKey(array $result, Exam $exam): string
    {
        $state = $result['state'];
        $alreadyExpired = $state === 'closed'
            && ! ($result['admin_closed'] ?? false)
            && ($result['time_mins'] ?? 0) >= (int) $exam->duration_mins;

        if ($state === 'expired' || $alreadyExpired) {
            return 'Expired';
        }

        return $state === 'ready' ? 'Ready' : 'Closed';
    }

    public function result($id, Request $request, ExamAttempts $attempts)
    {
        $exam = Exam::published()->findOrFail($id);
        // page() settles an attempt whose clock has run out, so an expired attempt
        // arrives here graded instead of being turned away to the exam page
        $state = $attempts->page($request->user(), $exam);
        $isResult = in_array($state['state'], ['submitted', 'expired'], true) && isset($state['score']);
        if (! $isResult) {
            return redirect(url("exams/show/$id"));
        }

        $review = $attempts->review($request->user(), $exam);
        $score = (float) $state['score'];
        // Only attempts the student can start without an admin count as left.
        $attemptsLeft = ($state['admin_closed'] ?? false) || ($state['retake_locked'] ?? false)
            ? 0
            : max(0, (int) $state['attempts_allowed'] - (int) $state['attempts_used']);

        return view('web.exams.result', [
            'exam' => $exam,
            'result' => [
                'score' => $score,
                'passed' => $exam->isPassingScore($score),
                'passing_score' => (int) $exam->passing_score,
                'correct' => $review['correct'] ?? null,
                'wrong' => $review['wrong'] ?? null,
                'unanswered' => $review['unanswered'] ?? null,
                'total' => $review['total'] ?? $exam->questions()->count(),
                'time_mins' => $state['time_mins'] ?? null,
                'time_secs' => $state['time_secs'] ?? null,
                // the time ran out: the score is real, and the page says where it
                // came from
                'time_up' => $state['state'] === 'expired',
                'attempt' => (int) ($state['attempts_used'] ?? 1),
                'attempts_allowed' => (int) ($state['attempts_allowed'] ?? 1),
                'attempts_left' => $attemptsLeft,
            ],
            // the right option only reaches the page when no attempt is left
            'review' => $this->reviewForPage($review, $attemptsLeft === 0),
        ]);
    }

    /**
     * The stored review in the shape the page reads.
     *
     * The right option is dropped here, on the server, rather than hidden in the
     * markup: a page that carries the answer key can be shown to anyone, and an
     * exam can be reopened for the same student.
     */
    private function reviewForPage(?array $review, bool $withKey): ?array
    {
        if ($review === null) {
            return null;
        }

        return array_map(fn ($item) => [
            'title' => (string) $item['title'],
            'chosen' => $item['chosen'] === null ? null : (string) $item['chosen'],
            'correct' => (bool) $item['correct'],
            'answer' => $withKey ? (string) $item['answer'] : null,
        ], $review['items']);
    }
}
