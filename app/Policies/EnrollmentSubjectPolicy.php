<?php

namespace App\Policies;

use App\Models\EnrollmentSubject;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class EnrollmentSubjectPolicy
{
    use HandlesAuthorization;

    public function view(User $user, EnrollmentSubject $enrollmentSubject)
    {
        return $user->institution_id === $enrollmentSubject->enrollment->institution_id;
    }

    public function update(User $user, EnrollmentSubject $enrollmentSubject)
    {
        return $user->institution_id === $enrollmentSubject->enrollment->institution_id;
    }
}
