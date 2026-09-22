<?php

namespace App\Policies;

use App\Models\EnrollmentSubject;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class EnrollmentSubjectPolicy
{
    use HandlesAuthorization;

    public function view(User $user, EnrollmentSubject $enrollmentSubject): bool
    {
        $enrollment = $enrollmentSubject->enrollment;

        if (!$enrollment || $enrollment->institution_id !== $user->institution_id) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isStudent()) {
            return $user->student
                && $user->student->id === $enrollment->student_id;
        }

        if ($user->isGuardian()) {
            return $user->guardian?->students()
                ->where('students.id', $enrollment->student_id)
                ->exists() ?? false;
        }

        if ($user->isTeacher()) {
            return $user->teacher?->academicAssignments()
                ->where('section_id', $enrollment->section_id)
                ->exists() ?? false;
        }

        return false;
    }

    public function update(User $user, EnrollmentSubject $enrollmentSubject)
    {
        return $user->institution_id === $enrollmentSubject->enrollment->institution_id;
    }
}
