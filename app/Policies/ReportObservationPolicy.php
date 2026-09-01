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

        // Si es docente, SOLO puede gestionar sus propias observaciones
        if ($user->isTeacher()) {
            return $user->teacher->id === $reportObservation->teacher_id;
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
