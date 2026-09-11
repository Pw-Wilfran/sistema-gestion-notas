<?php

namespace App\Policies;

use App\Models\Recovery;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class RecoveryPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Recovery $recovery): bool
    {
        if ((int) $recovery->institution_id !== (int) $user->institution_id) return false;
        return $user->hasRole('ADMINISTRADOR') || $user->id === $recovery->teacher?->user_id;
    }

    public function create(User $user, \App\Models\AcademicAssignment $assignment): bool
    {
        if ((int) $user->institution_id !== (int) $assignment->institution_id) {
            return false;
        }

        if ($user->hasRole('ADMINISTRADOR')) {
            return true;
        }

        if ($user->hasRole('DOCENTE')) {
            return $assignment->teacher_id === $user->teacher?->id;
        }

        return false;
    }

    public function update(User $user, Recovery $recovery): bool
    {
        if ((int) $recovery->institution_id !== (int) $user->institution_id) return false;
        return $user->hasRole('ADMINISTRADOR') || $user->id === $recovery->teacher?->user_id;
    }

    public function cancel(User $user, Recovery $recovery): bool
    {
        if ((int) $recovery->institution_id !== (int) $user->institution_id) return false;
        return $user->hasRole('ADMINISTRADOR') || $user->id === $recovery->teacher?->user_id;
    }
}
