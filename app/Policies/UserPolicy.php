<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    public function update(User $actor, User $user): Response
    {
        if (! $actor->can('users.manage')) {
            return Response::deny();
        }
        // Only a super administrator may modify another super administrator.
        if ($user->isSuperAdmin() && ! $actor->isSuperAdmin()) {
            return Response::deny('Only a super administrator can modify this account.');
        }

        return Response::allow();
    }

    public function delete(User $actor, User $user): Response
    {
        if ($actor->is($user)) {
            return Response::deny('You cannot delete your own account.');
        }
        if ($user->isSuperAdmin() && ! $actor->isSuperAdmin()) {
            return Response::deny('Only a super administrator can delete this account.');
        }
        if ($user->isSuperAdmin() && static::superAdminCount() <= 1) {
            return Response::deny('The last super administrator cannot be deleted.');
        }

        return $actor->can('users.manage') ? Response::allow() : Response::deny();
    }

    public static function superAdminCount(): int
    {
        return User::query()->where('is_active', true)
            ->whereHas('role', fn ($q) => $q->where('slug', Role::SUPER_ADMIN))->count();
    }
}
