<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cat;
use App\Models\Exam;
use App\Models\Message;
use App\Models\Role;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdminHomeController extends Controller
{
    public function index()
    {
        $studentRole = Role::where('name', 'student')->first();
        $studentRoleId = $studentRole ? $studentRole->id : null;

        $data['studentsCount'] = $studentRoleId
            ? User::where('role_id', $studentRoleId)->count()
            : 0;
        $data['catsCount'] = Cat::count();
        $data['skillsCount'] = Skill::count();
        $data['examsCount'] = Exam::count();
        $data['activeExamsCount'] = Exam::active()->count();
        $data['messagesCount'] = Message::count();

        if (Auth::user()->role->name == 'superadmin') {
            $adminRoleIds = Role::whereIn('name', ['admin', 'superadmin'])->pluck('id');
            $data['adminsCount'] = User::whereIn('role_id', $adminRoleIds)->count();
        }

        $data['newestStudents'] = $studentRoleId
            ? User::where('role_id', $studentRoleId)->orderBy('id', 'DESC')->take(5)->get()
            : collect();

        $data['newestMessages'] = Message::orderBy('id', 'DESC')->take(5)->get();

        $data['attempts'] = DB::table('exam_user')
            ->whereNotNull('score')
            ->orderBy('updated_at', 'DESC')
            ->take(5)
            ->get();

        $data['attemptUsers'] = User::whereIn('id', $data['attempts']->pluck('user_id'))
            ->get()
            ->keyBy('id');

        $data['attemptExams'] = Exam::whereIn('id', $data['attempts']->pluck('exam_id'))
            ->get()
            ->keyBy('id');

        return view('admin.home.index')->with($data);
    }
}
