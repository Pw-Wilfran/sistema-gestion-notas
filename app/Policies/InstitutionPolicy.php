<?php

namespace App\Policies;

use App\Models\Institution;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class InstitutionPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Institution $institution): Response
    {
        if (!$user->isAdmin()) {
            return Response::deny('No tiene permisos para realizar esta acción.');
        }

        if ($user->institution_id === null || $user->institution_id === $institution->id) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin() && $user->institution_id === null;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Institution $institution): Response
    {
        if (!$user->isAdmin()) {
            return Response::deny('No tiene permisos para realizar esta acción.');
        }

        if ($user->institution_id === null || $user->institution_id === $institution->id) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Institution $institution): Response
    {
        if ($user->isAdmin() && $user->institution_id === null) {
            return Response::allow();
        }

        return Response::deny('No tiene permisos para eliminar instituciones.');
    }

    /**
     * Determine whether the user can toggle the model's active status.
     */
    public function toggle(User $user, Institution $institution): Response
    {
        if (!$user->isAdmin()) {
            return Response::deny('No tiene permisos para realizar esta acción.');
        }

        if ($user->institution_id === null || $user->institution_id === $institution->id) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }
}
