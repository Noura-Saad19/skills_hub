<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ExamAttempts
{
    public function start(User $student, Exam $exam): array
    {
        abort_unless((int) $exam->duration_mins > 0 && $exam->questions()->exists(), 422, 'This exam is not ready to start.');
        return $this->locked($student, $exam, function ($attempt) use ($student, $exam) {
            if ($attempt === null) {
                $student->exams()->attach($exam->id, ['status' => 'opened', 'started_at' => now()]);
                return ['state' => 'open', 'remaining' => $this->remaining($exam, now())];
            }
            if ($attempt->status === 'opened' && $attempt->started_at === null) {
                $this->update($attempt, ['started_at' => now(), 'score' => null, 'time_mins' => null]);
                return ['state' => 'open', 'remaining' => $this->remaining($exam, now())];
            }
            return $this->state($exam, $attempt);
        });
    }

    public function inspect(User $student, Exam $exam): array
    {
        return $this->locked($student, $exam, fn ($attempt) => $this->state($exam, $attempt, false));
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
            return $withWebReview ? $result + ['review' => $review, 'review_id' => $reviewId] : $result;
        });
    }

    public function setAvailability(User $student, Exam $exam, bool $reopen): void
    {
        $this->locked($student, $exam, function ($attempt) use ($reopen) {
            abort_if($attempt === null, 404);
            $this->update($attempt, $reopen
                ? ['status' => 'opened', 'started_at' => null, 'review_id' => null]
                : ['status' => 'closed']);
        });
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
