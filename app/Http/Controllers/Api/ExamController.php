<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ExamResource;
use App\Models\Exam;
use App\Services\ExamAttempts;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class ExamController extends Controller
{
    public function show($id)
    {
        return new ExamResource(Exam::published()->findOrFail($id));
    }

    public function showQuestions($id, Request $request, ExamAttempts $attempts)
    {
        $exam = Exam::published()->findOrFail($id);
        $state = $attempts->inspect($request->user(), $exam);
        abort_unless($state['state'] === 'open', 409, 'An active attempt is required.');
        return (new ExamResource($exam->load('questions')))->additional(['attempt' => $state]);
    }

    public function start($id, Request $request, ExamAttempts $attempts)
    {
        $state = $attempts->start($request->user(), Exam::published()->findOrFail($id));
        $payload = Arr::except($state, ['review_id']);
        if ($state['state'] !== 'open') {
            $message = [
                'submitted' => 'web.examAlreadySubmitted',
                'closed' => 'web.examAttemptClosed',
                'expired' => 'web.examTimeEnded',
            ][$state['state']] ?? 'web.examAttemptClosed';
            $payload['message'] = __($message);
        }
        return response()->json($payload, $state['state'] === 'open' ? 200 : 409);
    }

    public function submit($id, Request $request, ExamAttempts $attempts)
    {
        $data = $request->validate(['answers' => 'required|array|max:255', 'answers.*' => 'required|in:1,2,3,4']);
        $result = $attempts->grade($request->user(), Exam::published()->findOrFail($id), $data['answers']);
        return response()->json(Arr::except($result, ['review_id']), $result['state'] === 'submitted' ? 200 : 409);
    }
}
