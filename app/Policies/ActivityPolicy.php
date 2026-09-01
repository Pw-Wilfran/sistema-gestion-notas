<?php

namespace App\Policies;

use App\Models\Activity;
use App\Models\AcademicAssignment;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Log;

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
            return $assignment->teacher_id == $user->teacher?->id;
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
            return $activity->assignment->teacher_id == $user->teacher?->id;
        }

        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user, ?AcademicAssignment $assignment = null): bool
    {
        Log::info('ActivityPolicy@create', [
            'user_id' => $user->id,
            'isTeacher' => $user->isTeacher(),
            'teacher_id' => $user->teacher?->id,
            'assignment_teacher_id' => $assignment?->teacher_id,
            'match' => $assignment && $user->teacher ? ($assignment->teacher_id === $user->teacher->id) : false,
            'match_loose' => $assignment && $user->teacher ? ($assignment->teacher_id == $user->teacher->id) : false,
        ]);

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isTeacher() && $assignment) {
            // Usamos == en lugar de === para evitar problemas de tipos de MySQL
            return $assignment->teacher_id == $user->teacher?->id;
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
            return $activity->assignment->teacher_id == $user->teacher?->id;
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
