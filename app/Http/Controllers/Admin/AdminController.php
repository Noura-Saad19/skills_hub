<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Support\PasswordRules;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminController extends Controller{
    public function index(Request $request)
    {
        // a database that has the super admin role but never the admin one used to
        // take this page down on a null role
        $superAdminRole = Role::firstOrCreate(['name' => 'superadmin']);
        $adminRole = Role::firstOrCreate(['name' => 'admin']);

        $search = trim((string) $request->get('q', ''));

        $admins = User::whereIn('role_id', [$superAdminRole->id, $adminRole->id]);

        if ($search !== '') {
            // a person is found by either thing they are known by here
            $like = '%'.$search.'%';

            $admins->where(function ($query) use ($like) {
                $query->where('name', 'like', $like)->orWhere('email', 'like', $like);
            });
        }

        $data['admins'] = $admins->orderBy('id', 'DESC')->paginate(15)->withQueryString();
        $data['search'] = $search;
        return view('admin.admins.index')->with($data);
    }


    public function create()
    {
        $data['roles'] = Role::select('id', 'name')
            ->whereIn('name', ['superadmin', 'admin'])->get();
        return view('admin.admins.create')->with($data);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => PasswordRules::rules(),
            'role_id' => ['required', Rule::exists('roles', 'id')->whereIn('name', ['admin', 'superadmin'])],
        ]);

        // role_id is validated above and attached here, never mass assigned
        $user = new User([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);
        $user->role()->associate(Role::findOrFail($request->role_id));
        $user->save();
        event(new Registered($user));
        return redirect(url("dashboard/admins"));

    }

    public function promote($id)
    {
        $admin = User::whereHas('role', fn ($role) => $role->where('name', 'admin'))->findOrFail($id);
        $admin->role()->associate(Role::firstOrCreate(['name' => 'superadmin']));
        $admin->save();
        return back();
    }

    public function demote($id, Request $request){
        $admin = User::whereHas('role', fn ($role) => $role->where('name', 'superadmin'))->findOrFail($id);
        abort_if($request->user()->is($admin), 403);
        $admin->role()->associate(Role::firstOrCreate(['name' => 'admin']));
        $admin->save();
        return back();
    }

    public function delete(User $user, Request $request){
        abort_unless(in_array($user->role?->name, ['admin', 'superadmin'], true), 404);
        abort_if($request->user()->is($user), 403);
        try {
            $user->delete();
            $msg = __('admin.rowDeleted');
        } catch (\Exception $e) {
            report($e);
            $msg = __('admin.cannotDelete').' '.__('admin.deleteReason', [
                'reason' => \Illuminate\Support\Str::limit($e->getMessage(), 200),
            ]);
        }
        $request->session()->flash('msg', $msg);
        return redirect(url("dashboard/admins"));

    }

}
