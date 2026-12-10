<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The attempt lifecycle for one student and one exam.
 *
 * There is a single row per student and exam in `exam_user`, and it holds the
 * attempt that is running or the one that ended last. An exam allows a set
 * number of attempts (`exams.attempts_allowed`, one by default), so starting
 * again reuses that row with a fresh clock rather than adding a second one.
 * Only an admin closes or reopens an attempt.
 */
class ExamAttempts
{
    public function start(User $student, Exam $exam): array
    {
        abort_unless((int) $exam->duration_mins > 0 && $exam->questions()->exists(), 422, 'This exam is not ready to start.');

        return $this->locked($student, $exam, function ($attempt) use ($student, $exam) {
            if ($attempt === null) {
                $student->exams()->attach($exam->id, [
                    'status' => 'opened',
                    'started_at' => now(),
                    'attempts_used' => 1,
                ]);

                return ['state' => 'open', 'remaining' => $this->remaining($exam, now())];
            }

            $state = $this->state($exam, $attempt);
            if ($state['state'] === 'open') {
                // the attempt is still running: the student resumes it, with the
                // clock where they left it
                return $state;
            }
            if ($state['state'] === 'ready' || $this->mayRetry($exam, $attempt)) {
                return $this->begin($attempt, $exam);
            }

            return $state;
        });
    }

    public function inspect(User $student, Exam $exam): array
    {
        return $this->locked($student, $exam, fn ($attempt) => $this->state($exam, $attempt, false));
    }

    /**
     * What the exam page shows: the real state of the attempt, with one whose
     * clock ran out closed here rather than left looking open, and whether the
     * start button belongs on the page.
     *
     * The page used to read the raw status, so an attempt that had run out of
     * time still looked open and the page offered a start button next to a
     * message saying the session had ended. The button then only led to a
     * refusal.
     */
    public function page(User $student, Exam $exam): array
    {
        return $this->locked($student, $exam, function ($attempt) use ($exam) {
            $state = $this->state($exam, $attempt);
            // closed with no score is how an attempt that ran out of time ends up
            // once it has been settled; the admin's close is the other way, and
            // it keeps its own wording
            if ($state['state'] === 'closed' && ! $attempt->admin_closed) {
                $state = ['state' => 'expired'];
            }
            $canStart = in_array($state['state'], ['ready', 'open'], true)
                || ($attempt !== null && $this->mayRetry($exam, $attempt));

            return ['state' => $state['state'], 'can_start' => $canStart] + $state;
        });
    }

    /**
     * Keep the answers picked so far on the running attempt.
     *
     * The questions page sends one of these in the background for every choice,
     * so a closed tab or a dropped connection costs nothing. Nothing is graded
     * here: the score still comes from the submitted form.
     */
    public function saveAnswers(User $student, Exam $exam, array $answers): array
    {
        return $this->locked($student, $exam, function ($attempt) use ($exam, $answers) {
            $state = $this->state($exam, $attempt, false);
            if ($state['state'] !== 'open') {
                return ['state' => $state['state'], 'saved' => 0];
            }

            // only questions of this exam can be answered, whatever the request says
            $questions = $exam->questions()->whereIn('id', array_keys($answers))->pluck('id')->all();
            $saved = 0;

            foreach ($questions as $questionId) {
                $choice = (int) $answers[$questionId];
                $kept = DB::table('exam_answers')
                    ->where('exam_user_id', $attempt->id)
                    ->where('question_id', $questionId)
                    ->first();

                if ($kept === null) {
                    DB::table('exam_answers')->insert([
                        'exam_user_id' => $attempt->id,
                        'question_id' => $questionId,
                        'choice' => $choice,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    DB::table('exam_answers')->where('id', $kept->id)
                        ->update(['choice' => $choice, 'updated_at' => now()]);
                }

                $saved++;
            }

            return ['state' => 'open', 'saved' => $saved];
        });
    }

    /**
     * The answers kept for the current attempt, keyed by question.
     */
    public function savedAnswers(User $student, Exam $exam): array
    {
        $attempt = $this->attemptRow($student, $exam);

        if ($attempt === null) {
            return [];
        }

        return DB::table('exam_answers')
            ->where('exam_user_id', $attempt->id)
            ->pluck('choice', 'question_id')
            ->all();
    }

    public function grade(User $student, Exam $exam, array $answers, bool $withWebReview = false): array
    {
        return $this->locked($student, $exam, function ($attempt) use ($exam, $answers, $withWebReview) {
            $state = $this->state($exam, $attempt);
            if ($state['state'] !== 'open') {
                return $state;
            }
            $questions = $exam->questions()->get();
            $total = $questions->count();
            abort_if($total === 0, 422, 'This exam has no questions.');
            $points = $answered = 0;
            $review = [];
            foreach ($questions as $question) {
                $chosen = isset($answers[$question->id]) ? (int) $answers[$question->id] : null;
                $right = (int) $question->right_ans;
                if ($chosen !== null) {
                    $answered++;
                    $points += $chosen === $right ? 1 : 0;
                }
                if ($withWebReview) {
                    // the review carries the question, the option the student picked
                    // and whether it was right. It carries no option list and no key:
                    // an exam can be reopened, so anything here travels to whoever the
                    // student shows the page to.
                    $review[] = [
                        'title' => $question->title,
                        'chosen' => $chosen === null ? null : (string) $question->{'option_'.$chosen},
                        'correct' => $chosen !== null && $chosen === $right,
                    ];
                }
            }
            $result = [
                'state' => 'submitted', 'score' => round($points * 100 / $total, 2),
                'time_mins' => $this->minutes($attempt->started_at), 'correct' => $points,
                'wrong' => $answered - $points, 'unanswered' => $total - $answered, 'total' => $total,
            ];
            $reviewId = $withWebReview ? (string) Str::uuid() : null;
            $this->update($attempt, [
                'score' => $result['score'], 'time_mins' => $result['time_mins'],
                'status' => 'closed', 'review_id' => $reviewId,
            ]);
            // the answers were graded into the score, so the drafts are done
            $this->forgetAnswers($attempt->id);

            return $withWebReview ? $result + ['review' => $review, 'review_id' => $reviewId] : $result;
        });
    }

    /**
     * Close an attempt, or reopen it for one more try. Admin only: this is the
     * one place an attempt ends other than by submitting or running out of time.
     */
    public function setAvailability(User $student, Exam $exam, bool $reopen): void
    {
        $this->locked($student, $exam, function ($attempt) use ($reopen, $exam) {
            abort_if($attempt === null, 404);

            if ($reopen) {
                // exactly one more attempt: the count goes one below the limit so
                // the next start lands on it, and the clock has not started yet
                $this->update($attempt, [
                    'status' => 'opened',
                    'started_at' => null,
                    'review_id' => null,
                    'admin_closed' => false,
                    'attempts_used' => max(0, $this->allowed($exam) - 1),
                ]);
                $this->forgetAnswers($attempt->id);

                return;
            }

            $this->update($attempt, ['status' => 'closed', 'admin_closed' => true]);
        });
    }

    /**
     * Open a new attempt on the row that already exists: a full clock, no score
     * and no answers carried over.
     */
    private function begin(object $attempt, Exam $exam): array
    {
        $this->update($attempt, [
            'status' => 'opened',
            'started_at' => now(),
            'score' => null,
            'time_mins' => null,
            'review_id' => null,
            'admin_closed' => false,
            'attempts_used' => (int) $attempt->attempts_used + 1,
        ]);
        $this->forgetAnswers($attempt->id);

        return ['state' => 'open', 'remaining' => $this->remaining($exam, now())];
    }

    /**
     * Whether the student still has an attempt to spend.
     *
     * An attempt the admin closed does not count as a spent one: it is a hold,
     * and it stays one until the admin reopens it.
     */
    private function mayRetry(Exam $exam, object $attempt): bool
    {
        return ! $attempt->admin_closed && (int) $attempt->attempts_used < $this->allowed($exam);
    }

    private function allowed(Exam $exam): int
    {
        return max(1, (int) ($exam->attempts_allowed ?? 1));
    }

    private function attemptRow(User $student, Exam $exam): ?object
    {
        return DB::table('exam_user')
            ->where('user_id', $student->id)
            ->where('exam_id', $exam->id)
            ->orderBy('id')
            ->first();
    }

    private function forgetAnswers(int $attemptId): void
    {
        DB::table('exam_answers')->where('exam_user_id', $attemptId)->delete();
    }

    private function locked(User $student, Exam $exam, callable $action): array|null
    {
        return DB::transaction(function () use ($student, $exam, $action) {
            $student->newQuery()->whereKey($student->id)->lockForUpdate()->firstOrFail();
            $attempts = DB::table('exam_user')->where('user_id', $student->id)->where('exam_id', $exam->id)
                ->orderBy('id')->limit(2)->lockForUpdate()->get();
            abort_if($attempts->count() > 1, 409, 'Duplicate historical attempts require review.');
            return $action($attempts->first());
        });
    }

    private function state(Exam $exam, ?object $attempt, bool $closeExpired = true): array
    {
        if ($attempt === null || ($attempt->status === 'opened' && $attempt->started_at === null)) {
            return ['state' => 'ready'];
        }
        if ($attempt->status === 'closed') {
            return $attempt->score === null ? ['state' => 'closed'] : [
                'state' => 'submitted', 'score' => $attempt->score, 'time_mins' => $attempt->time_mins,
                'review_id' => $attempt->review_id,
            ];
        }
        $remaining = $this->remaining($exam, $attempt->started_at);
        if ($remaining <= 0) {
            if ($closeExpired) {
                $this->update($attempt, ['score' => null, 'time_mins' => $this->minutes($attempt->started_at), 'status' => 'closed']);
                // nothing will be graded from them, so the drafts can go
                $this->forgetAnswers($attempt->id);
            }
            return ['state' => 'expired'];
        }
        return ['state' => 'open', 'remaining' => $remaining];
    }

    private function remaining(Exam $exam, $startedAt): int
    {
        return max(0, (int) $exam->duration_mins * 60 - $this->elapsed($startedAt));
    }

    private function elapsed($startedAt): int
    {
        return max(0, now()->getTimestamp() - Carbon::parse($startedAt)->getTimestamp());
    }

    private function minutes($startedAt): int
    {
        return min(32767, intdiv($this->elapsed($startedAt), 60));
    }

    private function update(object $attempt, array $values): void
    {
        DB::table('exam_user')->where('id', $attempt->id)->update($values + ['updated_at' => now()]);
    }
}
