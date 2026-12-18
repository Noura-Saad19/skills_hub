<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Role;
use App\Services\ExamAttempts;
use App\Models\User;
use Illuminate\Http\Request;
use App\Notifications\ExamReopened;
use App\Support\NotificationAudience;

class AdminStudentController extends Controller
{
    public function index(Request $request)
    {
        $studentRole = Role::where('name', 'student')->first();
        $search = trim((string) $request->get('q', ''));

        $students = User::where('role_id', $studentRole->id);

        if ($search !== '') {
            // the two columns an admin looks a student up by
            $students->where(function ($query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        $data['students'] = $students->orderBy('id', 'DESC')->paginate(15)->withQueryString();
        $data['search'] = $search;

        return view('admin.students.index')->with($data);
    }

    public function showScores($id)
    {
        $student = User::findOrFail($id);
        if ($student->role->name !== 'student') {
            return back();
        }
        $data['students'] = $student;
        $data['exams'] = $student->exams;
        return view('admin.students.show-scores')->with($data);
    }

    public function openExam($studentId, $examId, ExamAttempts $attempts)
    {
        $student = $this->student($studentId);
        $exam = Exam::findOrFail($examId);

        $attempts->setAvailability($student, $exam, true);

        // the bell: nothing else tells the student the door was opened again
        NotificationAudience::send($student, new ExamReopened($exam));

        return back();
    }

    public function closeExam($studentId, $examId, ExamAttempts $attempts)
    {
        $attempts->setAvailability($this->student($studentId), Exam::findOrFail($examId), false);
        return back();
    }

    private function student($id): User
    {
        return User::whereHas('role', fn ($role) => $role->where('name', 'student'))->findOrFail($id);
    }
}
