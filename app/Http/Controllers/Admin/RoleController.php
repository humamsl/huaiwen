<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoleRequest;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        $roles = Role::query()->withCount('users')->orderByDesc('is_system')->orderBy('name')->get();

        return view('admin.roles.index', ['roles' => $roles, 'permissions' => config('permissions')]);
    }

    public function create(): View
    {
        return view('admin.roles.form', ['role' => new Role(['permissions' => []]), 'permissions' => config('permissions')]);
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        Role::create($request->validated() + ['permissions' => []]);

        return redirect()->route('admin.roles.index')->with('success', 'Role created.');
    }

    public function edit(Role $role): View
    {
        Gate::authorize('update', $role);

        return view('admin.roles.form', ['role' => $role, 'permissions' => config('permissions')]);
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        Gate::authorize('update', $role);
        $data = $request->validated();
        $data['permissions'] ??= [];

        if ($role->is_system) {
            unset($data['slug']); // system role identifiers are fixed
        }

        $role->update($data);

        return redirect()->route('admin.roles.index')->with('success', 'Role updated.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        $response = Gate::inspect('delete', $role);
        if ($response->denied()) {
            return back()->with('error', $response->message() ?: 'This role cannot be deleted.');
        }

        $role->delete();

        return redirect()->route('admin.roles.index')->with('success', 'Role deleted.');
    }
}
