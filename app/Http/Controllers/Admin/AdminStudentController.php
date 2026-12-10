<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Role;
use App\Services\ExamAttempts;
use App\Models\User;
use Illuminate\Http\Request;

class AdminStudentController extends Controller
{
    public function index()
    {

        $studentRole = Role::where('name', 'student')->first();
        $data['students'] = User::where('role_id', $studentRole->id)
            ->orderBy('id', 'DESC')->get();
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
        $attempts->setAvailability($this->student($studentId), Exam::findOrFail($examId), true);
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
