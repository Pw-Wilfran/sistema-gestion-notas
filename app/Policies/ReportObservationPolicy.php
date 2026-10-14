<?php

namespace App\Policies;

use App\Models\ReportObservation;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ReportObservationPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user)
    {
        return $user->hasRole('ADMINISTRADOR') || $user->hasRole('DOCENTE');
    }

    private function manage(User $user, ReportObservation $reportObservation): bool
    {
        // Validación de pertenencia institucional (nadie puede cruzar instituciones)
        if (!$reportObservation->enrollment || $user->institution_id !== $reportObservation->enrollment->institution_id) {
            return false;
        }

        // Si es admin, tiene acceso a su institución
        if ($user->isAdmin()) {
            return true;
        }

        // Si es docente
        if ($user->isTeacher() && $user->teacher) {
            // Caso 1: Observación general (course_subject_id es null)
            // Solo el director actual de la sección de la matrícula puede gestionarla
            if ($reportObservation->course_subject_id === null) {
                $section = $reportObservation->enrollment->section;
                return $section && (int) $section->director_teacher_id === (int) $user->teacher->id;
            }

            // Caso 2: Observación por asignatura (course_subject_id != null)
            // Conserva la política existente: autoría individual del docente
            return (int) $user->teacher->id === (int) $reportObservation->teacher_id;
        }

        return false;
    }

    public function view(User $user, ReportObservation $reportObservation)
    {
        return $this->manage($user, $reportObservation);
    }

    public function create(User $user)
    {
        return $user->hasRole('ADMINISTRADOR') || $user->hasRole('DOCENTE');
    }

    public function update(User $user, ReportObservation $reportObservation)
    {
        return $this->manage($user, $reportObservation);
    }

    public function delete(User $user, ReportObservation $reportObservation)
    {
        return $this->manage($user, $reportObservation);
    }
}
