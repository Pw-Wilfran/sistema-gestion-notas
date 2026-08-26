<?php

namespace App\Policies;

use App\Models\Grade;
use App\Models\User;

class GradePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isTeacher();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Grade $grade): bool
    {
        // Validación de pertenencia institucional
        if ($grade->enrollment->academicYear->institution_id !== $user->institution_id) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isTeacher()) {
            return $grade->activity->assignment->teacher_id === $user->teacher->id;
        }

        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        // En GradeController/ActivityGradebookController la lógica
        // se maneja a nivel de actividad/asignación, pero protegemos globalmente.
        return $user->isAdmin() || $user->isTeacher();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Grade $grade): bool
    {
        // Validación de pertenencia institucional
        if ($grade->enrollment->academicYear->institution_id !== $user->institution_id) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isTeacher()) {
            // Se asume que la relación en Activity es `assignment` y en Assignment es `teacher_id`
            $assignment = $grade->activity->assignment ?? null;
            if ($assignment && $assignment->teacher_id === $user->teacher->id) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Grade $grade): bool
    {
        return $this->update($user, $grade);
    }
}
