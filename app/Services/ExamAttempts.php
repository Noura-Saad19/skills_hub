<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Notifications\AttemptGradedAfterTime;
use App\Notifications\ExamClosedOnTime;
use App\Notifications\ExamSubmitted;
use App\Support\NotificationAudience;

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
    /**
     * The attempts that are still running, each against its own exam's clock.
     *
     * The demo commands ask this before they touch anything: emptying the content
     * or deleting a visitor's rows under a sitting exam loses that visitor's
     * attempt, and the exam page promises that neither a reset nor a cleanup
     * interrupts one.
     *
     * An attempt whose time has run out is not running: the app settles it the
     * next time its owner opens the exam page, so an abandoned one cannot hold the
     * demo back for good.
     */
    public static function runningCount(): int
    {
        return DB::table('exam_user')
            ->join('exams', 'exams.id', '=', 'exam_user.exam_id')
            ->where('exam_user.status', 'opened')
            ->whereNotNull('exam_user.started_at')
            ->select('exam_user.started_at', 'exams.duration_mins')
            ->get()
            ->filter(fn ($row) => Carbon::parse($row->started_at)
                ->addMinutes((int) $row->duration_mins)
                ->isFuture())
            ->count();
    }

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
            // An attempt closed with no score and not by an admin is one whose
            // questions went away: the student starts again even though the
            // attempt count is used up. An admin's close is the other way and
            // still needs an admin to reopen it.
            // Only when the questions are really gone: a closed attempt with no
            // score beside an exam that still has its questions is the old
            // expiry row, and that one keeps its message and its refusal.
            $abandoned = $state['state'] === 'abandoned';

            // Ready covers an explicit admin reopen, which remains an override.
            if ($state['state'] === 'ready' || $abandoned || $this->mayRetry($exam, $attempt, $state)) {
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

            // a running attempt whose questions are gone cannot be sat: it is
            // closed here with no score, so the page draws a start button instead
            // of a dead one
            if ($state['state'] === 'open' && ! $exam->questions()->exists()) {
                $state = $this->abandon($exam, $attempt, $this->elapsed($attempt->started_at));
            }

            // an attempt that ran out of time is settled with a score, so it is
            // closed like a handed-in one; the page still says the time ended
            if ($state['state'] === 'submitted' && ! empty($state['time_up'])) {
                $state['state'] = 'expired';
            }
            // a row written before expiry graded anything has a closed attempt and
            // no score: the admin's close is the other way, and keeps its wording.
            // With the questions gone there is nothing to expire into, so the
            // attempt is reported as abandoned and the student can start again.
            if ($state['state'] === 'closed' && ! $attempt->admin_closed) {
                $state = ['state' => $exam->questions()->exists() ? 'expired' : 'abandoned'];
            }
            $canStart = in_array($state['state'], ['ready', 'open', 'abandoned'], true)
                || ($attempt !== null && $this->mayRetry($exam, $attempt, $state));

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
        return $this->locked($student, $exam, function ($attempt) use ($student, $exam, $answers, $withWebReview) {
            $state = $this->state($exam, $attempt);
            if ($state['state'] !== 'open') {
                return $state;
            }

            $scored = $this->score($exam, $answers);

            if ($scored['score'] === null) {
                return $this->abandon($exam, $attempt, $this->elapsed($attempt->started_at));
            }

            $seconds = $this->elapsed($attempt->started_at);
            $result = [
                'state' => 'submitted', 'graded' => true, 'score' => $scored['score'],
                'time_mins' => $this->minutes($seconds), 'time_secs' => $this->seconds($seconds),
                'correct' => $scored['correct'], 'wrong' => $scored['wrong'],
                'unanswered' => $scored['unanswered'], 'total' => $scored['total'],
            ];
            // the review is stored with the attempt, not left in the session: a
            // student who comes back later still gets it, and the result page
            // stops degrading to a score and a time
            $document = $this->document($scored);
            $this->update($attempt, [
                'score' => $result['score'], 'time_mins' => $result['time_mins'],
                'time_secs' => $result['time_secs'],
                'status' => 'closed', 'time_up' => false, 'review' => json_encode($document),
            ]);
            // the answers were graded into the score, so the drafts are done
            $this->forgetAnswers($attempt->id);

            // The bell: the admins are told a student handed an exam in, with the
            // grade. Written inside the same transaction as the attempt, so a
            // rolled-back attempt takes its notice with it; the push may leave
            // before the commit, and the panel then reads the server, which is the
            // only thing that knows what was really written.
            NotificationAudience::send(
                NotificationAudience::admins(),
                new ExamSubmitted($student, $exam, $result['score'])
            );

            return $withWebReview ? $result + ['review' => $document] : $result;
        });
    }

    /**
     * Score one set of answers against the exam's questions.
     *
     * The submitted form and the answers kept on the way to a timeout both come
     * through here, so an attempt that ran out of time is scored by the same rule
     * as one that was handed in.
     */
    private function score(Exam $exam, array $answers): array
    {
        $questions = $exam->questions()->get();
        $total = $questions->count();

        if ($total === 0) {
            // Nothing to grade: the questions this attempt was written against
            // are gone, which happens when the demo content is rebuilt under a
            // running attempt. Grading cannot answer that, and throwing a 422 at
            // the exam page meant a student whose attempt went stale could not
            // open the exam at all until the next reset. The caller closes the
            // attempt instead.
            return ['score' => null, 'correct' => 0, 'wrong' => 0, 'unanswered' => 0, 'total' => 0, 'items' => []];
        }
        $points = $answered = 0;
        $review = [];
        foreach ($questions as $question) {
            $chosen = isset($answers[$question->id]) ? (int) $answers[$question->id] : null;
            $right = (int) $question->right_ans;
            if ($chosen !== null) {
                $answered++;
                $points += $chosen === $right ? 1 : 0;
            }
            // the review carries the question, the option the student picked,
            // whether it was right, and the right option as it read at grading
            // time. The right option stays in the database and is only handed to
            // the page when no attempt is left: an exam can be reopened, so
            // anything the page carries travels to whoever the student shows it to.
            $review[] = [
                'title' => $question->title,
                'chosen' => $chosen === null ? null : (string) $question->{'option_'.$chosen},
                'correct' => $chosen !== null && $chosen === $right,
                'answer' => (string) $question->{'option_'.$right},
            ];
        }

        return [
            'score' => round($points * 100 / $total, 2), 'correct' => $points,
            'wrong' => $answered - $points, 'unanswered' => $total - $answered,
            'total' => $total, 'items' => $review,
        ];
    }

    /**
     * The document the result page reads back out of the attempt row.
     */
    private function document(array $scored): array
    {
        return [
            'correct' => $scored['correct'], 'wrong' => $scored['wrong'],
            'unanswered' => $scored['unanswered'], 'total' => $scored['total'],
            'items' => $scored['items'],
        ];
    }

    /**
     * Settle an attempt whose clock ran out.
     *
     * The answers were kept as they were picked, so they are graded here instead
     * of dropped. The attempt ends with a score and a review, the result page
     * says the time ran out, and the profile keeps a row with something behind it
     * instead of one that leads nowhere.
     */
    private function expire(Exam $exam, object $attempt): array
    {
        $answers = DB::table('exam_answers')
            ->where('exam_user_id', $attempt->id)
            ->pluck('choice', 'question_id')
            ->all();

        $scored = $this->score($exam, $answers);
        // the clock was the exam's own length, to the second
        $seconds = max(0, (int) $exam->duration_mins * 60);

        if ($scored['score'] === null) {
            return $this->abandon($exam, $attempt, $seconds);
        }

        $this->update($attempt, [
            'score' => $scored['score'],
            'time_mins' => min(32767, intdiv($seconds, 60)),
            'time_secs' => $this->seconds($seconds),
            'status' => 'closed',
            'time_up' => true,
            'review' => json_encode($this->document($scored)),
        ]);
        $this->forgetAnswers($attempt->id);

        // The bell, both sides of the same event: the student whose time ran out
        // while they were away has seen no result page, and the admins want to know
        // an attempt closed on its own. A student who hands the exam in is not told
        // anything about the grade, because the result page already says it.
        $student = \App\Models\User::find($attempt->user_id);

        if ($student !== null) {
            NotificationAudience::send($student, new AttemptGradedAfterTime($exam, $scored['score']));
            NotificationAudience::send(
                NotificationAudience::admins(),
                new ExamClosedOnTime($student, $exam, $scored['score'])
            );
        }

        return [
            'state' => 'expired', 'score' => $scored['score'],
            'time_mins' => min(32767, intdiv($seconds, 60)), 'time_secs' => $this->seconds($seconds),
            'correct' => $scored['correct'], 'wrong' => $scored['wrong'],
            'unanswered' => $scored['unanswered'], 'total' => $scored['total'],
            'attempts_used' => (int) $attempt->attempts_used,
            'attempts_allowed' => $this->allowed($exam),
            'admin_closed' => false, 'time_up' => true,
            'retake_locked' => $this->retakeLocked($exam, $scored['score']),
        ];
    }

    /**
     * Close an attempt whose questions are gone, with no score.
     *
     * The student is told the demo data was rebuilt under them and that they can
     * start again. It is not an admin close, so the page does not say to ask an
     * admin, and it is not a fail: there was nothing to grade.
     */
    private function abandon(Exam $exam, object $attempt, int $seconds): array
    {
        $this->update($attempt, [
            'score' => null,
            'time_mins' => min(32767, intdiv($seconds, 60)),
            'time_secs' => $this->seconds($seconds),
            'status' => 'closed',
            'time_up' => false,
            'abandoned_at' => now(),
            'review' => null,
        ]);
        $this->forgetAnswers($attempt->id);

        return [
            'state' => 'abandoned',
            'time_mins' => min(32767, intdiv($seconds, 60)),
            'time_secs' => $this->seconds($seconds),
            'attempts_used' => (int) $attempt->attempts_used,
            'attempts_allowed' => $this->allowed($exam),
            'admin_closed' => false,
        ];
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
                    'review' => null,
                    'time_secs' => null,
                    'time_up' => false,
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
            'review' => null,
            'time_secs' => null,
            'time_up' => false,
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
    private function mayRetry(Exam $exam, object $attempt, array $state): bool
    {
        return ! $attempt->admin_closed && ! ($state['retake_locked'] ?? false)
            && (int) $attempt->attempts_used < $this->allowed($exam);
    }

    private function retakeLocked(Exam $exam, $score): bool
    {
        return $exam->lock_after_pass && $exam->isPassingScore($score);
    }

    private function allowed(Exam $exam): int
    {
        return max(1, (int) ($exam->attempts_allowed ?? 1));
    }

    /** Whether a closed attempt is one whose questions went away. */
    private function wasAbandoned(object $attempt): bool
    {
        return ($attempt->abandoned_at ?? null) !== null;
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
        if ($attempt->status === 'closed' && $this->wasAbandoned($attempt)) {
            return [
                'state' => 'abandoned', 'time_mins' => $attempt->time_mins,
                'time_secs' => $attempt->time_secs ?? null,
                'attempts_used' => (int) $attempt->attempts_used,
                'attempts_allowed' => $this->allowed($exam),
                'admin_closed' => false,
            ];
        }
        if ($attempt->status === 'closed') {
            return $attempt->score === null ? [
                'state' => 'closed', 'time_mins' => $attempt->time_mins,
                'admin_closed' => (bool) $attempt->admin_closed,
            ] : [
                'state' => 'submitted', 'score' => $attempt->score, 'time_mins' => $attempt->time_mins,
                'time_secs' => $attempt->time_secs ?? null,
                'attempts_used' => (int) $attempt->attempts_used,
                'attempts_allowed' => $this->allowed($exam),
                'admin_closed' => (bool) $attempt->admin_closed,
                'time_up' => (bool) ($attempt->time_up ?? false),
                'retake_locked' => $this->retakeLocked($exam, $attempt->score),
            ];
        }
        $remaining = $this->remaining($exam, $attempt->started_at);
        if ($remaining <= 0) {
            if ($closeExpired) {
                return $this->expire($exam, $attempt);
            }
            return ['state' => 'expired'];
        }
        return ['state' => 'open', 'remaining' => $remaining];
    }

    /**
     * The review kept with the student's graded attempt, or null when there is
     * nothing usable. It holds the right option, so only the result page asks
     * for it, and only hands it on when no attempt is left.
     */
    public function review(User $student, Exam $exam): ?array
    {
        $attempt = $this->attemptRow($student, $exam);

        return $attempt === null || $attempt->status !== 'closed' ? null : $this->storedReview($attempt);
    }

    /**
     * The review kept on the attempt, or null when there is nothing usable.
     *
     * A stored document is read item by item by the result page, so its shape is
     * checked here rather than trusted.
     */
    private function storedReview(object $attempt): ?array
    {
        if (! isset($attempt->review) || ! is_string($attempt->review) || $attempt->review === '') {
            return null;
        }


        $document = json_decode($attempt->review, true);
        if (! is_array($document) || ! isset($document['items']) || ! is_array($document['items']) || $document['items'] === []) {
            return null;
        }

        foreach ($document['items'] as $item) {
            if (! is_array($item)
                || ! array_key_exists('title', $item)
                || ! array_key_exists('correct', $item)
                || ! array_key_exists('chosen', $item)
                || ! array_key_exists('answer', $item)
                || ! (is_string($item['chosen']) || $item['chosen'] === null)
                || ! is_string($item['title'])
                || ! is_string($item['answer'])) {
                return null;
            }
        }

        return [
            'correct' => (int) ($document['correct'] ?? 0),
            'wrong' => (int) ($document['wrong'] ?? 0),
            'unanswered' => (int) ($document['unanswered'] ?? 0),
            'total' => (int) ($document['total'] ?? count($document['items'])),
            'items' => $document['items'],
        ];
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

    private function seconds(int $seconds): int
    {
        return min(4294967295, max(0, $seconds));
    }

    private function update(object $attempt, array $values): void
    {
        DB::table('exam_user')->where('id', $attempt->id)->update($values + ['updated_at' => now()]);
    }
}
