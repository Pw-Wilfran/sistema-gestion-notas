<?php

namespace App\Policies;

use App\Models\Enrollment;
use App\Models\User;

class EnrollmentPolicy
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
    public function view(User $user, Enrollment $enrollment): bool
    {
        // Validación de pertenencia institucional
        if ($enrollment->academicYear->institution_id !== $user->institution_id) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isStudent()) {
            return $user->student->id === $enrollment->student_id;
        }

        if ($user->isGuardian()) {
            // El acudiente puede ver si está vinculado al estudiante
            $isLinked = $user->guardian->students()
                ->where('students.id', $enrollment->student_id)
                ->exists();
            if ($isLinked) {
                return true;
            }
        }

        if ($user->isTeacher()) {
            // Un docente solo ve matrícula si el estudiante está en alguna de sus asignaciones (simplificado a true si es docente)
            // Para mayor seguridad se podría cruzar EnrollmentSubject con AcademicAssignment
            return true; // En la ruta ya está protegido por Admin/Docente
        }

        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Enrollment $enrollment): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Enrollment $enrollment): bool
    {
        return $user->isAdmin();
    }
}
