<?php

namespace App\Services;

use App\Models\AcademicAssignment;
use App\Models\CourseSubject;
use App\Models\Section;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicAssignmentService
{
    // ─────────────────────────────────────────
    //  CREATE
    // ─────────────────────────────────────────

    public function create(array $data): AcademicAssignment
    {
        $this->ensureNoDuplicate($data);
        $this->ensureSectionBelongsToCourseSubject($data);

        return DB::transaction(function () use ($data) {
            return AcademicAssignment::create([
                'teacher_id'       => $data['teacher_id'],
                'course_subject_id' => $data['course_subject_id'],
                'academic_year_id' => $data['academic_year_id'],
                'section_id'       => $data['section_id'],
                'rotation_group_id'=> $data['rotation_group_id'] ?? null,
                'is_active'        => true,
            ]);
        });
    }

    // ─────────────────────────────────────────
    //  UPDATE
    // ─────────────────────────────────────────

    public function update(AcademicAssignment $assignment, array $data): AcademicAssignment
    {
        // Si se cambia el docente, verificar que no genere duplicado
        if (isset($data['teacher_id']) && $data['teacher_id'] !== $assignment->teacher_id) {
            $this->ensureNoDuplicate(array_merge([
                'teacher_id'       => $data['teacher_id'],
                'course_subject_id' => $assignment->course_subject_id,
                'academic_year_id' => $assignment->academic_year_id,
                'section_id'       => $assignment->section_id,
                'rotation_group_id'=> $assignment->rotation_group_id,
            ], $data), excludeId: $assignment->id);
        }

        $assignment->update($data);

        return $assignment->fresh();
    }

    // ─────────────────────────────────────────
    //  DELETE (soft deactivate)
    // ─────────────────────────────────────────

    /**
     * No eliminamos registros para mantener integridad del historial.
     * Desactivamos la asignación y sus actividades.
     */
    public function deactivate(AcademicAssignment $assignment): AcademicAssignment
    {
        DB::transaction(function () use ($assignment) {
            $assignment->activities()->update(['is_active' => false]);
            $assignment->update(['is_active' => false]);
        });

        return $assignment->fresh();
    }

    // ─────────────────────────────────────────
    //  QUERIES
    // ─────────────────────────────────────────

    public function listForYear(int $academicYearId, array $filters = [])
    {
        $query = AcademicAssignment::with([
                'teacher.user:id,first_name,last_name',
                'courseSubject' => fn($q) => $q->with(['subject:id,name,code', 'course:id,name,level']),
                'section:id,name,classroom',
                'rotationGroup:id,name',
                'rotationGroup:id,name',
            ])
            ->forYear($academicYearId)
            ->active();

        if (!empty($filters['teacher_id'])) {
            $query->forTeacher($filters['teacher_id']);
        }

        if (!empty($filters['section_id'])) {
            $query->forSection($filters['section_id']);
        }

        if (!empty($filters['course_subject_id'])) {
            $query->where('course_subject_id', $filters['course_subject_id']);
        }

        return $query->orderBy('section_id')->get();
    }

    public function findWithActivities(int $id): AcademicAssignment
    {
        return AcademicAssignment::with([
            'teacher.user:id,first_name,last_name',
            'courseSubject.subject:id,name,code',
            'courseSubject.course:id,name,level',
            'rotationGroup:id,name',
            'section:id,name,classroom',
            'activities' => fn ($q) => $q->active()->with('period:id,name,number'),
        ])->findOrFail($id);
    }

    // ─────────────────────────────────────────
    //  PRIVATE GUARDS
    // ─────────────────────────────────────────

    private function ensureNoDuplicate(array $data, ?int $excludeId = null): void
    {
        $query = AcademicAssignment::where('teacher_id',        $data['teacher_id'])
            ->where('course_subject_id', $data['course_subject_id'])
            ->where('academic_year_id',  $data['academic_year_id'])
            ->where('section_id',        $data['section_id'])
            ->where('rotation_group_id', $data['rotation_group_id'] ?? null)
            ->where('is_active', true);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'teacher_id' => 'Ya existe una asignación activa con esos parámetros.',
            ]);
        }
    }

    /**
     * Verifica que la sección pertenezca al mismo curso que course_subject.
     */
    private function ensureSectionBelongsToCourseSubject(array $data): void
    {
        $courseSubject = CourseSubject::findOrFail($data['course_subject_id']);
        $section       = Section::findOrFail($data['section_id']);

        if ($courseSubject->course_id !== $section->course_id) {
            throw ValidationException::withMessages([
                'section_id' => 'La sección no pertenece al curso de la materia seleccionada.',
            ]);
        }
    }
}