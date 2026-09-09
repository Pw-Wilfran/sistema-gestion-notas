<?php

namespace App\Policies;

use App\Models\Guardian;
use App\Models\User;

class GuardianPolicy
{
    /**
     * ADMIN puede ver todos los acudientes.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Un acudiente solo puede ver su propio perfil.
     * El ADMIN puede ver cualquiera de su institución (o superadmin cualquiera).
     */
    public function view(User $user, Guardian $guardian): bool
    {
        if ($user->isAdmin()) {
            return $user->institution_id === null || $user->institution_id === $guardian->institution_id;
        }

        if ($user->isGuardian()) {
            return $user->guardian
                && $user->guardian->id === $guardian->id
                && ($user->institution_id === null || $user->institution_id === $guardian->institution_id);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Guardian $guardian): bool
    {
        return $user->isAdmin() && ($user->institution_id === null || $user->institution_id === $guardian->institution_id);
    }

    public function delete(User $user, Guardian $guardian): bool
    {
        return $user->isAdmin() && ($user->institution_id === null || $user->institution_id === $guardian->institution_id);
    }
}
