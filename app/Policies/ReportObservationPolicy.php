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

    public function view(User $user, ReportObservation $reportObservation)
    {
        return $user->institution_id === $reportObservation->enrollment->institution_id;
    }

    public function create(User $user)
    {
        return $user->hasRole('ADMINISTRADOR') || $user->hasRole('DOCENTE');
    }

    public function update(User $user, ReportObservation $reportObservation)
    {
        return $user->institution_id === $reportObservation->enrollment->institution_id;
    }

    public function delete(User $user, ReportObservation $reportObservation)
    {
        return $user->institution_id === $reportObservation->enrollment->institution_id;
    }
}
