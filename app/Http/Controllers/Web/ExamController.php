<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExamController extends Controller
{
    public function start($examId, Request $request)
    {
        $user = Auth::user();
        $exam = Exam::findOrFail($examId);
        $pivotRow = $user->exams()->where('exam_id', $examId)->first();

        // an attempt that is still running keeps its clock: pressing start again
        // continues it instead of handing out a fresh duration
        if ($pivotRow !== null and $pivotRow->pivot->status === 'opened') {

            if ($this->attemptExpired($examId, $exam, $pivotRow)) {
                $this->closeExpiredAttempt($examId, $pivotRow, $request);

                return redirect(url("exams/show/$examId"))
                    ->withErrors([__('web.examExpired')]);
            }

            // a lost session clock: the row still knows when this attempt began
            if (session("exam_started_$examId") === null and $pivotRow->pivot->created_at !== null) {
                $request->session()->put(
                    "exam_started_$examId",
                    Carbon::parse($pivotRow->pivot->created_at)->toDateTimeString()
                );
            }

            return redirect(url("exams/questions/$examId"));
        }

        // a new attempt: the first one, or a previous attempt that was closed
        if ($pivotRow === null) {
            $user->exams()->attach($examId, ['status' => 'opened']);
        } else {
            // reopening clears whatever the closed attempt left behind, so it can
            // never be mistaken for a scored one
            $user->exams()->updateExistingPivot($examId, [
                'score' => null,
                'time_mins' => null,
                'status' => 'opened',
            ]);
        }

        // the timer belongs to this attempt, not to the row's created_at
        $request->session()->put("exam_started_$examId", Carbon::now()->toDateTimeString());
        // a fresh attempt starts with no result left from the previous one
        $request->session()->forget("exam_result_$examId");

        return redirect(url("exams/questions/$examId"));
    }

    public function show($examId, Request $request)
    {
        $exam = Exam::findOrFail($examId);
        $user = Auth::user();
        $pivotRow = $user !== null
            ? $user->exams()->where('exam_id', $examId)->first()
            : null;

        // the server closes an attempt whose time ran out, before the page is
        // drawn: nothing was submitted, so nothing is scored
        if ($this->attemptExpired($examId, $exam, $pivotRow)) {
            $this->closeExpiredAttempt($examId, $pivotRow, $request);

            return redirect(url("exams/show/$examId"))
                ->withErrors([__('web.examExpired')]);
        }

        $data['exam'] = $exam;
        $data['canViewStartBtn'] = true;

        // hide the button only when there is a real result, not just because
        // the row is closed with nothing in it
        if ($pivotRow !== null and $pivotRow->pivot->score !== null) {
            $data['canViewStartBtn'] = false;
        }

        return view('web.exams.show')->with($data);
    }

    /**
     * An attempt is in progress when the pivot row is still open and this session
     * holds its clock. How the student arrived does not matter, so a refresh, a
     * back button or a second tab all keep working.
     */
    protected function attemptIsOpen($examId, $user, $pivotRow)
    {
        if ($user === null or session("exam_started_$examId") === null) {
            return false;
        }

        return $pivotRow !== null and $pivotRow->pivot->status === 'opened';
    }

    /**
     * Minutes since this attempt started. The session clock is the truth while she
     * is in the same browser; the pivot row is the fallback for a session that was
     * lost, and it is the only thing left once the session clock is gone.
     */
    protected function attemptMinutes($examId, $pivotRow)
    {
        $startedAt = session("exam_started_$examId");

        if ($startedAt !== null) {
            return (int) Carbon::now()->diffInMinutes(Carbon::parse($startedAt));
        }

        if ($pivotRow !== null and $pivotRow->pivot->created_at !== null) {
            return (int) Carbon::now()->diffInMinutes(Carbon::parse($pivotRow->pivot->created_at));
        }

        return null;
    }

    /**
     * The attempt ran past the exam duration. An exam with no duration never
     * expires, and a row that is already closed is left alone.
     */
    protected function attemptExpired($examId, $exam, $pivotRow)
    {
        if ($pivotRow === null or $pivotRow->pivot->status !== 'opened') {
            return false;
        }

        $duration = (int) $exam->duration_mins;

        if ($duration <= 0) {
            return false;
        }

        $minutes = $this->attemptMinutes($examId, $pivotRow);

        return $minutes !== null and $minutes > $duration;
    }

    /**
     * Close an attempt that ran out of time. The answers only exist in the browser
     * until submit, so there is nothing to score: the row keeps the minutes it ran
     * and no score at all, and that pair is what marks it as timed out rather than
     * submitted. time_mins is a smallint, so the value is clamped.
     */
    protected function closeExpiredAttempt($examId, $pivotRow, Request $request)
    {
        if ($pivotRow === null) {
            return;
        }

        $minutes = $this->attemptMinutes($examId, $pivotRow);
        $minutes = $minutes === null ? null : max(0, min($minutes, 32767));

        Auth::user()->exams()->updateExistingPivot($examId, [
            'score' => null,
            'time_mins' => $minutes,
            'status' => 'closed',
        ]);

        $request->session()->forget("exam_started_$examId");
        $request->session()->forget("exam_result_$examId");
    }

    public function questions($examId, Request $request){
        $exam = Exam::findOrFail($examId);
        $user = Auth::user();
        $pivotRow = $user->exams()->where('exam_id', $examId)->first();

        // the time ran out while she was on this page: close the attempt and say so
        if ($this->attemptExpired($examId, $exam, $pivotRow)) {
            $this->closeExpiredAttempt($examId, $pivotRow, $request);

            return redirect(url("exams/show/$examId"))
                ->withErrors([__('web.examExpired')]);
        }

        // already submitted in this session: the questions page is finished
        if (session("exam_result_$examId") !== null) {
            return redirect(url("exams/result/$examId"));
        }

        if (! $this->attemptIsOpen($examId, $user, $pivotRow)) {
            return redirect(url("exams/show/$examId"));
        }

        $data['exam'] = $exam;

        return view('web.exams.questions')->with($data);
    }

    public function submit($examId, Request $request){
        $user = Auth::user();
        $exam = Exam::findOrFail($examId);
        $pivotRow = $user->exams()->where('exam_id', $examId)->first();

        // a second submit of the same attempt: show the stored result instead of
        // scoring the exam twice
        if (session("exam_result_$examId") !== null) {
            return redirect(url("exams/result/$examId"));
        }

        // the time ran out before this submit: close the attempt with no score, and
        // write nothing for the answers she still had on screen
        if ($this->attemptExpired($examId, $exam, $pivotRow)) {
            $this->closeExpiredAttempt($examId, $pivotRow, $request);

            return redirect(url("exams/show/$examId"))
                ->withErrors([__('web.examExpired')]);
        }

        // no open attempt in this session (already submitted from another tab, or
        // never started): say why nothing was saved instead of going back silently
        if (! $this->attemptIsOpen($examId, $user, $pivotRow)) {
            return redirect(url("exams/show/$examId"))
                ->withErrors([__('web.examExpired')]);
        }

        $request->validate([
            'answers' => 'required|array',
            'answers.*' => 'required|in:1,2,3,4',
        ]);

        //Calculate Score
        $points = 0;
        $answered = 0;
        $totalQuesNum = $exam->questions->count();
        $review = [];

        foreach ($exam->questions as $question) {
            $chosen = isset($request->answers[$question->id])
                ? (int) $request->answers[$question->id]
                : null;
            $rightAnswer = (int) $question->right_ans;

            if ($chosen !== null) {
                $answered += 1;
                if ($chosen === $rightAnswer) {
                    $points += 1;
                }
            }

            // kept for the result page: the question, its options, what was
            // picked and which one is right
            $review[] = [
                'title' => $question->title,
                'options' => [
                    1 => $question->option_1,
                    2 => $question->option_2,
                    3 => $question->option_3,
                    4 => $question->option_4,
                ],
                'chosen' => $chosen,
                'right' => $rightAnswer,
            ];
        }
        // no questions means nothing to divide by
        $score = $totalQuesNum > 0 ? round(($points / $totalQuesNum) * 100, 2) : 0;

        //Calculate Time Mins
        // the row is loaded at the top, and attemptExpired() has already stopped the
        // case where the attempt ran past the exam duration
        $timeMins = (int) $this->attemptMinutes($examId, $pivotRow);

        // score, time and status land in one write
        $user->exams()->updateExistingPivot($examId, [
            'score' => $score,
            'time_mins' => $timeMins,
            'status' => 'closed',
        ]);

        $request->session()->forget("exam_started_$examId");

        // the right/wrong breakdown lives in the session, not in a new column:
        // it survives a refresh of the result page, and a brand new session
        // falls back to score and time from the pivot
        $request->session()->put("exam_result_$examId", [
            'score' => $score,
            'time_mins' => $timeMins,
            'correct' => $points,
            'wrong' => max($answered - $points, 0),
            'unanswered' => max($totalQuesNum - $answered, 0),
            'total' => $totalQuesNum,
            'review' => $review,
        ]);

        return redirect(url("exams/result/$examId"));
    }

    public function result($examId)
    {
        $exam = Exam::findOrFail($examId);
        $user = Auth::user();

        $result = session("exam_result_$examId");

        if ($result === null) {
            // nothing submitted in this session: show what the pivot holds and
            // let the view hide the right/wrong block
            $pivotRow = $user->exams()->where('exam_id', $examId)->first();

            if ($pivotRow === null or $pivotRow->pivot->score === null) {
                return redirect(url("exams/show/$examId"))
                    ->withErrors([__('web.examNotSubmitted')]);
            }

            $result = [
                'score' => $pivotRow->pivot->score,
                'time_mins' => $pivotRow->pivot->time_mins,
                'correct' => null,
                'wrong' => null,
                'unanswered' => null,
                'total' => $exam->questions->count(),
                'review' => null,
            ];
        }

        return view('web.exams.result')->with([
            'exam' => $exam,
            'result' => $result,
        ]);
    }


}
