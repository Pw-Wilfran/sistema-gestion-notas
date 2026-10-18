<?php

namespace App\Policies;

use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class DisciplineResultPolicy
{
    use HandlesAuthorization;

    /**
     * Valida que el usuario sea docente de la misma institución y el director de grupo asignado.
     */
    private function isAssignedDirector(User $user, Enrollment $enrollment): bool
    {
        // 1. Aislamiento institucional multi-tenant estricto
        if ((int) $user->institution_id !== (int) $enrollment->institution_id) {
            return false;
        }

        // 2. Solo docentes activos con perfil
        if (!$user->isTeacher() || !$user->teacher) {
            return false;
        }

        // 3. Director de grupo actualmente asignado a la sección de la matrícula
        $section = $enrollment->section;
        return $section && (int) $section->director_teacher_id === (int) $user->teacher->id;
    }

    public function view(User $user, Enrollment $enrollment): bool
    {
        return $this->isAssignedDirector($user, $enrollment);
    }

    public function update(User $user, Enrollment $enrollment): bool
    {
        return $this->isAssignedDirector($user, $enrollment);
    }
}
