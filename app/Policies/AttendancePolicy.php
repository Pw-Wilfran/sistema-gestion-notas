<?php

namespace App\Policies;

use App\Models\AcademicAssignment;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Support\Facades\Log;

class AttendancePolicy
{
    use HandlesAuthorization;

    /**
     * Comprueba si el usuario tiene permiso para gestionar asistencia para una asignación específica.
     * Solo el profesor asignado (o administradores) puede hacerlo.
     */
    public function manage(User $user, AcademicAssignment $assignment): bool
    {
        // Validación de pertenencia institucional
        if ($assignment->academicYear->institution_id !== $user->institution_id) {
            return false;
        }

        // El rol ADMINISTRADOR tiene prioridad institucional completa
        if ($user->isAdmin()) {
            return true;
        }

        // Si es docente, únicamente puede gestionar sus propias asignaciones
        if ($user->teacher) {
            return $user->teacher->id === $assignment->teacher_id;
        }

        return false;
    }

    /**
     * Determine whether the user can view the attendances.
     */
    public function viewAny(User $user, AcademicAssignment $assignment): bool
    {
        Log::info("Policy manage called for user {$user->id} on assignment {$assignment->id}");
        return $this->manage($user, $assignment);
    }

    /**
     * Determine whether the user can create bulk attendances.
     */
    public function createBulk(User $user, AcademicAssignment $assignment): bool
    {
        return $this->manage($user, $assignment);
    }

    /**
     * Determine whether the user can update the attendances.
     */
    public function updateBulk(User $user, AcademicAssignment $assignment): bool
    {
        return $this->manage($user, $assignment);
    }
}
