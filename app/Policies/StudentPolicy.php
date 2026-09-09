<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Student $student): bool
    {
        if ($user->isAdmin()) {
            return $user->institution_id === null || $user->institution_id === $student->institution_id;
        }

        if ($user->isStudent()) {
            return $user->student
                && $user->student->id === $student->id
                && ($user->institution_id === null || $user->institution_id === $student->institution_id);
        }

        if ($user->isGuardian()) {
            return $user->guardian
                && ($user->institution_id === null || $user->institution_id === $student->institution_id)
                && $user->guardian->students()->where('students.id', $student->id)->exists();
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
    public function update(User $user, Student $student): bool
    {
        return $user->isAdmin() && ($user->institution_id === null || $user->institution_id === $student->institution_id);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Student $student): bool
    {
        return $user->isAdmin() && ($user->institution_id === null || $user->institution_id === $student->institution_id);
    }

    /**
     * Determine whether the user can toggle the model's active status.
     */
    public function toggle(User $user, Student $student): bool
    {
        return $this->update($user, $student);
    }

    /**
     * Determine whether the user can sync guardians for the student.
     */
    public function syncGuardians(User $user, Student $student): bool
    {
        return $this->update($user, $student);
    }
}
