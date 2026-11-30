<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->school_id !== null && $user->can('roles.manage');
    }

    public function create(User $user): bool
    {
        return $user->school_id !== null && $user->can('roles.manage');
    }

    public function update(User $user, Role $role): bool
    {
        return $user->school_id !== null
            && (int) $role->school_id === $user->school_id
            && $user->can('roles.manage');
    }

    public function delete(User $user, Role $role): bool
    {
        return $user->school_id !== null
            && (int) $role->school_id === $user->school_id
            && ! $role->is_system
            && $user->can('roles.manage');
    }
}
