<?php

namespace App\Policies;

use App\Models\User;
use App\Models\AcademicAssignment;
use Illuminate\Auth\Access\Response;

class AcademicAssignmentPolicy
{
    /**
     * Determine whether the user can view any assignments.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isTeacher();
    }

    public function view(User $user, AcademicAssignment $assignment): Response
    {
        if ($user->institution_id !== null && $user->institution_id !== $assignment->institution_id) {
            return Response::denyAsNotFound();
        }

        if ($user->isAdmin()) {
            return Response::allow();
        }

        if ($user->isTeacher() && $assignment->teacher_id === $user->teacher?->id) {
            return Response::allow();
        }

        return Response::deny('No tiene permisos para ver esta asignación académica.');
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, AcademicAssignment $assignment): Response
    {
        if (!$user->isAdmin()) {
            return Response::deny();
        }

        if ($user->institution_id !== null && $user->institution_id !== $assignment->institution_id) {
            return Response::denyAsNotFound();
        }

        return Response::allow();
    }

    public function delete(User $user, AcademicAssignment $assignment): Response
    {
        if (!$user->isAdmin()) {
            return Response::deny();
        }

        if ($user->institution_id !== null && $user->institution_id !== $assignment->institution_id) {
            return Response::denyAsNotFound();
        }

        return Response::allow();
    }
}
