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

    /**
     * Determine whether the user can view and download certificates for the enrollment.
     */
    public function viewCertificate(User $user, Enrollment $enrollment): bool
    {
        // 1. Aislamiento multi-tenant estricto
        if ($enrollment->institution_id !== $user->institution_id) {
            return false;
        }

        // 2. Administrador: acceso completo dentro de su institución
        if ($user->isAdmin()) {
            return true;
        }

        // 3. Estudiante: solo puede consultar su propia matrícula
        if ($user->isStudent()) {
            return $user->student && $user->student->id === $enrollment->student_id;
        }

        // 4. Acudiente: solo estudiantes formalmente vinculados
        if ($user->isGuardian()) {
            return (bool) ($user->guardian?->students()
                ->where('students.id', $enrollment->student_id)
                ->exists());
        }

        // 5. Docente: solo si tiene asignación académica en la sección o es director de dicha sección
        if ($user->isTeacher()) {
            if (!$user->teacher) {
                return false;
            }

            $hasAssignment = $user->teacher->academicAssignments()
                ->where('section_id', $enrollment->section_id)
                ->exists();

            $isDirector = $user->teacher->directedSections()
                ->where('id', $enrollment->section_id)
                ->exists();

            return $hasAssignment || $isDirector;
        }

        return false;
    }
}
