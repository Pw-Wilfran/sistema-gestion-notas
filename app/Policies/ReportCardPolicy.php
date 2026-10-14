<?php

namespace App\Policies;

use App\Models\ReportCard;
use App\Models\Enrollment;
use App\Models\User;
use App\Models\Section;
use Illuminate\Auth\Access\Response;

class ReportCardPolicy
{
    /**
     * ADMIN y DOCENTE pueden listar el catálogo de boletines.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isTeacher();
    }

    /**
     * B-008: Determina si el usuario puede ver/descargar un boletín específico.
     * Si pertenece a otra institución, responde 404 (denyAsNotFound).
     */
    public function view(User $user, ReportCard $reportCard): Response
    {
        // 1. Verificación directa de pertenencia a la misma institución
        if ($user->institution_id !== null && $user->institution_id !== $reportCard->institution_id) {
            return Response::denyAsNotFound();
        }

        $enrollment = $reportCard->enrollment;
        if (!$enrollment || ($user->institution_id !== null && $enrollment->institution_id !== $user->institution_id)) {
            return Response::denyAsNotFound();
        }

        // 2. Administrador: acceso a toda la institución
        if ($user->isAdmin()) {
            return Response::allow();
        }

        // 3. Docente: si tiene asignación académica en la sección del estudiante o es el director actual de la sección
        if ($user->isTeacher()) {
            $teacherId = $user->teacher?->id;
            $hasAssignment = $teacherId && $user->teacher->academicAssignments()
                ->where('section_id', $enrollment->section_id)
                ->exists();

            $isDirector = $teacherId && $enrollment->section && (int) $enrollment->section->director_teacher_id === (int) $teacherId;

            return ($hasAssignment || $isDirector)
                ? Response::allow() 
                : Response::deny('No tienes asignaciones académicas en la sección de este estudiante.');
        }

        // 4. Estudiante: solo su propio boletín
        if ($user->isStudent()) {
            return ($user->student && $user->student->id === $enrollment->student_id)
                ? Response::allow()
                : Response::denyAsNotFound();
        }

        // 5. Acudiente: solo sus acudidos
        if ($user->isGuardian()) {
            $isLinked = $user->guardian && $user->guardian->students()
                ->where('students.id', $enrollment->student_id)
                ->exists();

            return $isLinked
                ? Response::allow()
                : Response::denyAsNotFound();
        }

        return Response::deny('No autorizado para ver este boletín.');
    }

    /**
     * B-006: Generar boletín individual.
     * Solo ADMINISTRADOR y DOCENTE con asignación o dirección de grupo pueden generar.
     * ESTUDIANTE y ACUDIENTE tienen la generación denegada.
     */
    public function create(User $user, ?Enrollment $enrollment = null): Response
    {
        if ($enrollment === null) {
            return Response::deny('Matrícula no especificada.');
        }

        // 1. Aislamiento Multi-Tenant: acceso a otra institución retorna 404
        if ($user->institution_id !== null && $user->institution_id !== $enrollment->institution_id) {
            return Response::denyAsNotFound();
        }

        // 2. Bloqueo estricto a Estudiantes y Acudientes (solo lectura/descarga)
        if ($user->isStudent() || $user->isGuardian()) {
            return Response::deny('Los estudiantes y acudientes no están autorizados para generar boletines.');
        }

        // 3. Administrador del tenant
        if ($user->isAdmin()) {
            return Response::allow();
        }

        // 4. Docente: si tiene asignaciones en la sección o es el director actual de la sección
        if ($user->isTeacher()) {
            $teacherId = $user->teacher?->id;
            $hasAssignment = $teacherId && $user->teacher->academicAssignments()
                ->where('section_id', $enrollment->section_id)
                ->exists();

            $isDirector = $teacherId && $enrollment->section && (int) $enrollment->section->director_teacher_id === (int) $teacherId;

            return ($hasAssignment || $isDirector)
                ? Response::allow()
                : Response::deny('No tienes asignaciones académicas en la sección de este estudiante.');
        }

        return Response::deny('No autorizado para generar este boletín.');
    }

    /**
     * B-006: Generar boletines para toda una sección.
     * Solo ADMINISTRADOR y DOCENTE con asignación o dirección de grupo en la sección.
     */
    public function createSection(User $user, Section $section): Response
    {
        // 1. Aislamiento Multi-Tenant
        if ($user->institution_id !== null && $user->institution_id !== $section->institution_id) {
            return Response::denyAsNotFound();
        }

        // 2. Bloqueo estricto a Estudiantes y Acudientes
        if ($user->isStudent() || $user->isGuardian()) {
            return Response::deny('Los estudiantes y acudientes no están autorizados para generar boletines.');
        }

        // 3. Administrador del tenant
        if ($user->isAdmin()) {
            return Response::allow();
        }

        // 4. Docente: con asignaciones en la sección o si es el director actual de la sección
        if ($user->isTeacher()) {
            $teacherId = $user->teacher?->id;
            $hasAssignment = $teacherId && $user->teacher->academicAssignments()
                ->where('section_id', $section->id)
                ->exists();

            $isDirector = $teacherId && (int) $section->director_teacher_id === (int) $teacherId;

            return ($hasAssignment || $isDirector)
                ? Response::allow()
                : Response::deny('No tienes asignaciones académicas en esta sección.');
        }

        return Response::deny('No autorizado para generar boletines de esta sección.');
    }
}
