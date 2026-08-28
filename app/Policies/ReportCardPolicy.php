<?php

namespace App\Policies;

use App\Models\ReportCard;
use App\Models\Enrollment;
use App\Models\User;
use App\Models\Section;

class ReportCardPolicy
{
    /**
     * ADMIN y DOCENTE pueden listar. El controlador se encarga de filtrar
     * el contexto (secciones del docente) para evitar fugas.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isTeacher();
    }

    /**
     * Determina si el usuario puede ver un boletín específico.
     *
     * - ADMIN: siempre.
     * - DOCENTE: puede ver para descarga/supervisión.
     * - ESTUDIANTE: solo si el boletín corresponde a su propia matrícula.
     * - ACUDIENTE: solo si el estudiante matriculado está vinculado a él.
     */
    public function view(User $user, ReportCard $reportCard): bool
    {
        $enrollment = $reportCard->enrollment;

        if ($enrollment->academicYear->institution_id !== $user->institution_id) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isTeacher()) {
            return $user->teacher->academicAssignments()
                ->where('section_id', $enrollment->section_id)
                ->exists();
        }

        if ($user->isStudent()) {
            return $user->student?->id === $enrollment->student_id;
        }

        if ($user->isGuardian()) {
            return $user->guardian->students()
                ->where('students.id', $enrollment->student_id)
                ->exists();
        }

        return false;
    }

    /**
     * Generar boletín de un estudiante específico ($enrollment).
     * Se llama con: $this->authorize('create', [ReportCard::class, $enrollment])
     */
    public function create(User $user, ?Enrollment $enrollment = null): bool
    {
        if ($enrollment === null) {
            return false;
        }

        if ($enrollment->academicYear->institution_id !== $user->institution_id) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isTeacher()) {
            return $user->teacher->academicAssignments()
                ->where('section_id', $enrollment->section_id)
                ->exists();
        }

        if ($user->isStudent()) {
            return $user->student?->id === $enrollment->student_id;
        }

        if ($user->isGuardian()) {
            return $user->guardian->students()
                ->where('students.id', $enrollment->student_id)
                ->exists();
        }

        return false;
    }

    /**
     * Generar boletines para toda una sección.
     */
    public function createSection(User $user, Section $section): bool
    {
        if ($section->course->institution_id !== $user->institution_id) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isTeacher()) {
            return $user->teacher->academicAssignments()
                ->where('section_id', $section->id)
                ->exists();
        }

        return false;
    }
}
