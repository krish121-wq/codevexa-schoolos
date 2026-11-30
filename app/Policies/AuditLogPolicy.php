<?php

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\User;

class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || ($user->school_id !== null && $user->can('settings.manage'));
    }

    public function view(User $user, AuditLog $log): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->school_id !== null
            && $user->school_id === $log->school_id
            && $user->can('settings.manage');
    }
}
