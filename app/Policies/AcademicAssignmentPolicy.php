<?php

namespace App\Policies;

use App\Models\User;
use App\Models\AcademicAssignment;

class AcademicAssignmentPolicy
{
    /**
     * Determine whether the user can view the assignment results.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isTeacher();
    }

    public function view(User $user, AcademicAssignment $assignment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isTeacher()) {
            return $assignment->teacher_id === $user->teacher->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, AcademicAssignment $assignment): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, AcademicAssignment $assignment): bool
    {
        return $user->isAdmin();
    }
}
