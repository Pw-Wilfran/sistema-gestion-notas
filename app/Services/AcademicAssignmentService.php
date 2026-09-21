<?php

namespace App\Services;

use App\Enums\AcademicYearStatus;
use App\Models\AcademicAssignment;
use App\Models\AcademicYear;
use App\Models\CourseSubject;
use App\Models\Section;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicAssignmentService
{
    // ─────────────────────────────────────────
    //  CREATE
    // ─────────────────────────────────────────

    public function create(array $data, int $institutionId): AcademicAssignment
    {
        $this->ensureIntegrity($data, $institutionId);
        $this->ensureNoDuplicate($data);

        return DB::transaction(function () use ($data) {
            return AcademicAssignment::create([
                'teacher_id'        => $data['teacher_id'],
                'course_subject_id' => $data['course_subject_id'],
                'academic_year_id'  => $data['academic_year_id'],
                'section_id'        => $data['section_id'],
                'rotation_group_id' => $data['rotation_group_id'] ?? null,
                'is_active'         => true,
            ]);
        });
    }

    // ─────────────────────────────────────────
    //  UPDATE
    // ─────────────────────────────────────────

    public function update(AcademicAssignment $assignment, array $data, int $institutionId): AcademicAssignment
    {
        $this->ensureIntegrity(array_merge([
            'teacher_id'        => $assignment->teacher_id,
            'course_subject_id' => $assignment->course_subject_id,
            'academic_year_id'  => $assignment->academic_year_id,
            'section_id'        => $assignment->section_id,
            'rotation_group_id' => $assignment->rotation_group_id,
        ], $data), $institutionId, true);

        // Si se cambia el docente, verificar que no genere duplicado
        if (isset($data['teacher_id']) && $data['teacher_id'] !== $assignment->teacher_id) {
            $this->ensureNoDuplicate(array_merge([
                'teacher_id'        => $data['teacher_id'],
                'course_subject_id' => $assignment->course_subject_id,
                'academic_year_id'  => $assignment->academic_year_id,
                'section_id'        => $assignment->section_id,
                'rotation_group_id' => $assignment->rotation_group_id,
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
     * Bloquea si hay actividades con notas registradas.
     */
    public function deactivate(AcademicAssignment $assignment): AcademicAssignment
    {
        $this->ensureYearIsOpen($assignment->academic_year_id);
        $this->ensureNoGradesRegistered($assignment);

        DB::transaction(function () use ($assignment) {
            $assignment->activities()->update(['is_active' => false]);
            $assignment->update(['is_active' => false]);
        });

        return $assignment->fresh();
    }

    // ─────────────────────────────────────────
    //  QUERIES
    // ─────────────────────────────────────────

    public function listForYear(int $academicYearId, array $filters = [], int $perPage = 15)
    {
        // Limitar per_page máximo a 100 por seguridad
        $perPage = min($perPage, 100);

        $query = AcademicAssignment::with([
            // Eager loading selectivo — solo columnas necesarias para la tabla
            'teacher:id,user_id,document',
            'teacher.user:id,first_name,last_name',
            'section:id,course_id,name',          // course_id incluido para filtrado local en Angular
            'section.course:id,name',
            'courseSubject:id,course_id,subject_id,weekly_hours',
            'courseSubject.subject:id,name,code',
            'rotationGroup:id,name',
        ])
            ->forYear($academicYearId);

        if (isset($filters['is_active'])) {
            if (filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN)) {
                $query->active();
            } else {
                $query->where('is_active', false);
            }
        }

        if (!empty($filters['teacher_id'])) {
            $query->forTeacher($filters['teacher_id']);
        }

        if (!empty($filters['section_id'])) {
            $query->forSection($filters['section_id']);
        }

        if (!empty($filters['course_subject_id'])) {
            $query->where('course_subject_id', $filters['course_subject_id']);
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                // Search in teacher name
                $q->whereHas('teacher.user', function ($q2) use ($search) {
                    $q2->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%");
                })
                    // Search in subject name or code
                    ->orWhereHas('courseSubject.subject', function ($q2) use ($search) {
                        $q2->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        }

        return $query->orderBy('section_id')->paginate($perPage);
    }

    public function findForDashboard(int $id): AcademicAssignment
    {
        return AcademicAssignment::with([
            'teacher:id,user_id,document',
            'teacher.user:id,first_name,last_name',
            'courseSubject:id,course_id,subject_id,weekly_hours,annual_hours',
            'courseSubject.subject:id,name,code',
            'courseSubject.course:id,name',
            'rotationGroup:id,name',
            'section:id,course_id,name',
            'academicYear:id,year,grading_system_id',
            'academicYear.gradingSystem',
            'academicYear.periods' => function ($q) {
                $q->select('id', 'academic_year_id', 'name', 'number', 'status')
                    ->where('is_active', true)
                    ->orderBy('number');
            },
        ])
            ->withCount([
                'activities as activities_count' => fn($q) => $q->active(),
                'grades as grades_registered' // This uses the hasManyThrough relation
            ])
            ->findOrFail($id);
    }


    // ─────────────────────────────────────────
    //  PRIVATE GUARDS
    // ─────────────────────────────────────────

    /**
     * Valida reglas de negocio y de integridad institucional eficientemente.
     */
    private function ensureIntegrity(array $data, int $institutionId, bool $isUpdate = false): void
    {
        $year = AcademicYear::select('id', 'status', 'institution_id')->findOrFail($data['academic_year_id']);

        if ($year->status === AcademicYearStatus::CLOSED->value) {
            throw ValidationException::withMessages([
                'academic_year_id' => 'El año académico está CERRADO. No se pueden crear, editar ni eliminar asignaciones en un año cerrado.',
            ]);
        }
        if ($year->status !== AcademicYearStatus::ACTIVE->value && !$isUpdate) {
            throw ValidationException::withMessages([
                'academic_year_id' => 'Solo se pueden gestionar asignaciones en un año académico activo.',
            ]);
        }

        $teacher = \App\Models\Teacher::select('id', 'institution_id')->findOrFail($data['teacher_id']);
        $courseSubject = CourseSubject::select('id', 'course_id', 'institution_id')->findOrFail($data['course_subject_id']);
        $section = Section::select('id', 'course_id', 'academic_year_id', 'institution_id')->findOrFail($data['section_id']);

        if (
            $teacher->institution_id !== $institutionId ||
            $courseSubject->institution_id !== $institutionId ||
            $section->institution_id !== $institutionId ||
            $year->institution_id !== $institutionId
        ) {
            throw ValidationException::withMessages([
                'general' => 'Inconsistencia institucional detectada.',
            ]);
        }

        if (isset($data['rotation_group_id'])) {
            $rotationGroup = \App\Models\RotationGroup::select('id', 'section_id', 'institution_id')->findOrFail($data['rotation_group_id']);
            if ($rotationGroup->institution_id !== $institutionId) {
                throw ValidationException::withMessages([
                    'rotation_group_id' => 'Inconsistencia institucional detectada en el grupo de rotación.',
                ]);
            }
            if ($rotationGroup->section_id !== $section->id) {
                throw ValidationException::withMessages([
                    'rotation_group_id' => 'El grupo de rotación no pertenece a la sección seleccionada.',
                ]);
            }
        }

        if ($courseSubject->course_id !== $section->course_id) {
            throw ValidationException::withMessages([
                'section_id' => 'La sección no pertenece al curso de la materia seleccionada.',
            ]);
        }

        if ($section->academic_year_id !== (int) $data['academic_year_id']) {
            throw ValidationException::withMessages([
                'section_id' => 'La sección no pertenece al año académico seleccionado.',
            ]);
        }
    }

    private function ensureNoDuplicate(array $data, ?int $excludeId = null): void
    {
        $query = AcademicAssignment::where('course_subject_id', $data['course_subject_id'])
            ->where('academic_year_id',  $data['academic_year_id'])
            ->where('section_id',        $data['section_id'])
            ->where('is_active', true);

        // Manejar NULL de rotation_group_id explícitamente
        if (is_null($data['rotation_group_id'] ?? null)) {
            $query->whereNull('rotation_group_id');
        } else {
            $query->where('rotation_group_id', $data['rotation_group_id']);
        }

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'course_subject_id' => 'Ya existe una asignación activa para esta sección, materia y año académico.',
            ]);
        }
    }

    // Las verificaciones individuales se han unificado en ensureIntegrity

    private function ensureYearIsOpen(int $academicYearId): void
    {
        $year = AcademicYear::select('id', 'status')->findOrFail($academicYearId);
        if ($year->status === AcademicYearStatus::CLOSED->value) {
            throw ValidationException::withMessages([
                'academic_year_id' => 'El año académico está CERRADO. No se pueden crear, editar ni eliminar asignaciones en un año cerrado.',
            ]);
        }
    }

    /**
     * Bloquea la eliminación si la asignación tiene actividades con notas registradas.
     * Evita dejar calificaciones huérfanas y corromper PERIOD_RESULT.
     */
    private function ensureNoGradesRegistered(AcademicAssignment $assignment): void
    {
        $hasGrades = $assignment->activities()
            ->whereHas('grades')
            ->exists();

        if ($hasGrades) {
            throw ValidationException::withMessages([
                'assignment' => 'No se puede desactivar esta asignación porque tiene actividades con calificaciones registradas. Elimine primero las calificaciones.',
            ]);
        }
    }
}
