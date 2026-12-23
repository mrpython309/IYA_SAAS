<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\Role;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\SearchTerm;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $term = SearchTerm::like($request->string('q'));
        $users = User::query()
            ->with('role')
            ->when($term, function ($query) use ($term) {
                $query->where('name', 'like', $term)->orWhere('email', 'like', $term);
            })
            ->when($request->filled('role_id'), fn ($query) => $query->where('role_id', $request->integer('role_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $roles = Role::query()->orderBy('name')->get();

        return view('admin.users.index', compact('users', 'roles'));
    }

    public function create()
    {
        return view('admin.users.form', [
            'account' => new User(['status' => 'active']),
            'roles' => Role::query()->orderBy('name')->get(),
        ]);
    }

    public function store(UserRequest $request)
    {
        $account = User::query()->create($request->safe()->except('password_confirmation'));
        ActivityLogger::log('user.created', 'Created user '.$account->email.'.', $account);

        return redirect()->route('users.index')->with('success', 'User created.');
    }

    public function edit(User $user)
    {
        return view('admin.users.form', [
            'account' => $user,
            'roles' => Role::query()->orderBy('name')->get(),
        ]);
    }

    public function update(UserRequest $request, User $user)
    {
        if ($user->isSuperAdmin() && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Only a super admin can edit this account.');
        }

        $data = $request->safe()->except(['password', 'password_confirmation']);
        if ($request->filled('password')) {
            $data['password'] = $request->input('password');
        }

        if ($user->is($request->user()) && $data['status'] !== User::ACTIVE) {
            return back()->with('error', 'You cannot deactivate your own account.')->withInput();
        }

        $user->update($data);
        ActivityLogger::log('user.updated', 'Updated user '.$user->email.'.', $user);

        return redirect()->route('users.index')->with('success', 'User updated.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($user->isSuperAdmin() && ! $request->user()->isSuperAdmin()) {
            abort(403);
        }

        ActivityLogger::log('user.deleted', 'Deleted user '.$user->email.'.', $user);
        $user->delete();

        return redirect()->route('users.index')->with('success', 'User deleted.');
    }
}
