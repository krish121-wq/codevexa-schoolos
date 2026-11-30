<?php

namespace App\Policies;

use App\Models\School;
use App\Models\User;

class SchoolPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, School $school): bool
    {
        return $user->isSuperAdmin() || $user->school_id === $school->id;
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, School $school): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->school_id === $school->id && $user->can('settings.manage');
    }

    public function suspend(User $user, School $school): bool
    {
        return $user->isSuperAdmin() && ! $school->is_demo;
    }

    public function impersonate(User $user, School $school): bool
    {
        return $user->isSuperAdmin() && ! $school->isSuspended();
    }
}
