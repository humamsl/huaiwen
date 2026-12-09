<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\Role;
use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::query()->with('role')->orderBy('name')->paginate(20);

        return view('admin.users.index', compact('users'));
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User(['is_active' => true]), 'roles' => $this->roles()]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $this->guardSuperAdminRole($data['role_id']);

        User::create($data);

        return redirect()->route('admin.users.index')->with('success', 'Administrator created.');
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('admin.users.form', ['user' => $user, 'roles' => $this->roles()]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);
        $data = $request->validated();
        $this->guardSuperAdminRole($data['role_id']);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        // Prevent locking yourself out or removing the last super administrator.
        $losingSuper = $user->isSuperAdmin()
            && ((int) $data['role_id'] !== $user->role_id || ! $data['is_active']);
        if ($losingSuper && UserPolicy::superAdminCount() <= 1) {
            return back()->withInput()->with('error', 'The last active super administrator cannot be demoted or deactivated.');
        }
        if ($user->is(auth()->user()) && ! $data['is_active']) {
            return back()->withInput()->with('error', 'You cannot deactivate your own account.');
        }

        $user->update($data);

        return redirect()->route('admin.users.index')->with('success', 'Administrator updated.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $response = Gate::inspect('delete', $user);
        if ($response->denied()) {
            return back()->with('error', $response->message() ?: 'This account cannot be deleted.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'Administrator deleted.');
    }

    protected function roles()
    {
        return Role::query()->orderByDesc('is_system')->orderBy('name')->get();
    }

    protected function guardSuperAdminRole(int $roleId): void
    {
        $role = Role::find($roleId);
        abort_if($role?->isSuperAdmin() && ! auth()->user()->isSuperAdmin(), 403, 'Only a super administrator can assign this role.');
    }
}
