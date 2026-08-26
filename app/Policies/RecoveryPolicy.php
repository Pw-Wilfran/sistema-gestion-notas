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
        if ($recovery->enrollment->academicYear->institution_id !== $user->institution_id) return false;
        return $user->hasRole('ADMINISTRADOR') || $user->id === $recovery->teacher->user_id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole('ADMINISTRADOR') || $user->hasRole('DOCENTE');
    }

    public function update(User $user, Recovery $recovery): bool
    {
        if ($recovery->enrollment->academicYear->institution_id !== $user->institution_id) return false;
        return $user->hasRole('ADMINISTRADOR') || $user->id === $recovery->teacher->user_id;
    }

    public function cancel(User $user, Recovery $recovery): bool
    {
        if ($recovery->enrollment->academicYear->institution_id !== $user->institution_id) return false;
        return $user->hasRole('ADMINISTRADOR') || $user->id === $recovery->teacher->user_id;
    }
}
