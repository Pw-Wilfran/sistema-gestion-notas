<?php

namespace App\Policies;

use App\Models\AcademicAssignment;
use App\Models\Period;
use App\Models\PeriodResult;
use App\Models\Section;
use App\Models\User;

class PeriodResultPolicy
{
    /**
     * POST /api/periods/{period}/calculate-results
     * Solo admins de la misma institución.
     */
    public function calculate(User $user, Period $period): bool
    {
        if ($user->isAdmin()) {
            return $user->institution_id === $period->institution_id;
        }

        // Docentes pueden calcular para su propia asignación a través de calculateAssignment
        return false;
    }

    /**
     * POST /api/assignments/{assignment}/calculate-results
     * Admin o docente dueño de la asignación.
     */
    public function calculateAssignment(User $user, AcademicAssignment $assignment): bool
    {
        if ($user->isAdmin()) {
            return $user->institution_id === $assignment->institution_id;
        }

        if ($user->isTeacher()) {
            return $assignment->teacher_id == $user->teacher?->id;
        }

        return false;
    }

    /**
     * POST /api/sections/{section}/calculate-results
     * Solo admins.
     */
    public function calculateSection(User $user, Section $section): bool
    {
        return $user->isAdmin() && $user->institution_id === $section->institution_id;
    }
}
