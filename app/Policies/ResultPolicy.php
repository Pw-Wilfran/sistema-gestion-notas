<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Section;
use App\Models\Enrollment;

class ResultPolicy
{
    /**
     * Determine if the given user can view results for a whole section.
     */
    public function viewSectionResults(User $user, Section $section): bool
    {
        if ($section->course->institution_id !== $user->institution_id) {
            return false;
        }

        if ($user->hasRole(['ADMINISTRADOR'])) {
            return true;
        }

        // Si es profesor, verificar si tiene alguna asignación en esta sección
        if ($user->hasRole('DOCENTE')) {
            $teacherId = $user->teacher->id ?? null;
            if (!$teacherId) return false;

            return \App\Models\AcademicAssignment::where('section_id', $section->id)
                ->where('teacher_id', $teacherId)
                ->exists();
        }

        return false;
    }

    /**
     * Determine if the given user can view results for a specific enrollment.
     */
    public function viewEnrollmentResults(User $user, Enrollment $enrollment): bool
    {
        if ($enrollment->academicYear->institution_id !== $user->institution_id) {
            return false;
        }

        if ($user->hasRole(['ADMINISTRADOR'])) {
            return true;
        }

        if ($user->hasRole('DOCENTE')) {
            $teacherId = $user->teacher->id ?? null;
            if (!$teacherId) return false;

            return \App\Models\AcademicAssignment::where('section_id', $enrollment->section_id)
                ->where('teacher_id', $teacherId)
                ->exists();
        }

        return false;
    }
}
