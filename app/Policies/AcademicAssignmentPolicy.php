<?php

namespace App\Policies;

use App\Models\User;
use App\Models\AcademicAssignment;

class AcademicAssignmentPolicy
{
    /**
     * Determine whether the user can view the assignment results.
     */
    public function view(User $user, AcademicAssignment $assignment): bool
    {
        if ($user->hasRole(['ADMINISTRADOR'])) {
            return true;
        }

        // Si es profesor, verificar si la asignación le pertenece
        if ($user->hasRole('DOCENTE')) {
            $teacherId = $user->teacher->id ?? null;
            return $teacherId !== null && $assignment->teacher_id === $teacherId;
        }

        return false;
    }
}
