<?php

namespace App\Policies;

use App\Models\Activity;
use App\Models\AcademicAssignment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ActivityPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user, ?AcademicAssignment $assignment = null): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isTeacher() && $assignment) {
            return $assignment->teacher_id === $user->teacher?->id;
        }

        return false;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Activity $activity): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isTeacher()) {
            return $activity->assignment->teacher_id === $user->teacher?->id;
        }

        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user, ?AcademicAssignment $assignment = null): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isTeacher() && $assignment) {
            return $assignment->teacher_id === $user->teacher?->id;
        }

        return false;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Activity $activity): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isTeacher()) {
            return $activity->assignment->teacher_id === $user->teacher?->id;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Activity $activity): bool
    {
        return $this->update($user, $activity);
    }
}
