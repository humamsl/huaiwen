<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class RolePolicy
{
    public function update(User $actor, Role $role): Response
    {
        if ($role->isSuperAdmin() && ! $actor->isSuperAdmin()) {
            return Response::deny('Only a super administrator can modify this role.');
        }

        return $actor->can('users.manage') ? Response::allow() : Response::deny();
    }

    public function delete(User $actor, Role $role): Response
    {
        if ($role->is_system) {
            return Response::deny('System roles cannot be deleted.');
        }
        if ($role->users()->exists()) {
            return Response::deny('This role is assigned to administrators. Reassign them first.');
        }

        return $actor->can('users.manage') ? Response::allow() : Response::deny();
    }
}
