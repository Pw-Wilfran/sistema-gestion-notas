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
     * El ADMIN puede ver cualquiera.
     */
    public function view(User $user, Guardian $guardian): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isGuardian()) {
            return $user->guardian->id === $guardian->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Guardian $guardian): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Guardian $guardian): bool
    {
        return $user->isAdmin();
    }
}
