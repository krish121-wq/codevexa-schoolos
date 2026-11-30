<?php

namespace App\Policies;

use App\Models\PrivateFile;
use App\Models\User;

class PrivateFilePolicy
{
    public function view(User $user, PrivateFile $file): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->school_id !== null && $user->school_id === $file->school_id;
    }

    public function delete(User $user, PrivateFile $file): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->school_id !== null
            && $user->school_id === $file->school_id
            && ($user->can('settings.manage') || $file->uploaded_by === $user->id);
    }
}
