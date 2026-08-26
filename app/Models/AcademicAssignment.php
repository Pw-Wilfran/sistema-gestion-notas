<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class AcademicAssignment extends Model
{
    use \App\Traits\ScopedByInstitutionRelation;
    // El PK estándar es 'id', que coincide con la migración
    public $timestamps = true;

    public function getInstitutionPath(): string
    {
        return 'academicYear';
    }

    protected $fillable = [
        'teacher_id',
        'course_subject_id',
        'academic_year_id',
        'section_id',
        'rotation_group_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // ─── RELACIONES ───────────────────────────────────────────

    /**
     * Relación N:1 — Una asignación pertenece a un docente.
     */
    public function teacher()
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

    /**
     * Relación N:1 — Pertenece a una materia-grado.
     */
    public function courseSubject()
    {
        return $this->belongsTo(CourseSubject::class, 'course_subject_id');
    }

    /**
     * Relación N:1 — Pertenece a un año académico.
     */
    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    /**
     * Relación N:1 — Pertenece a una sección.
     */
    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    /**
     * Relación N:1 — Puede pertenecer a un grupo de rotación (nullable).
     */
    public function rotationGroup()
    {
        return $this->belongsTo(RotationGroup::class, 'rotation_group_id');
    }

    /**
     * Relación 1:N — Una asignación tiene varias actividades.
     */
    public function activities()
    {
        return $this->hasMany(Activity::class, 'assignment_id');
    }

    /**
     * Relación 1:N — Una asignación tiene varias calificaciones a través de sus actividades.
     */
    public function grades()
    {
        return $this->hasManyThrough(Grade::class, Activity::class, 'assignment_id', 'activity_id');
    }

    /**
     * Relación 1:N — Una asignación tiene registros de asistencia.
     */
    public function attendances()
    {
        return $this->hasMany(Attendance::class, 'assignment_id');
    }

     // ─────────────────────────────────────────
    //  SCOPES
    // ─────────────────────────────────────────
 
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
 
    public function scopeForYear(Builder $query, int $academicYearId): Builder
    {
        return $query->where('academic_year_id', $academicYearId);
    }
 
    public function scopeForTeacher(Builder $query, int $teacherId): Builder
    {
        return $query->where('teacher_id', $teacherId);
    }
 
    public function scopeForSection(Builder $query, int $sectionId): Builder
    {
        return $query->where('section_id', $sectionId);
    }

    // ─────────────────────────────────────────
    //  HELPERS
    // ─────────────────────────────────────────
 
    /**
     * Verifica si la asignación pertenece a un grupo de rotación
     */
    public function isRotation(): bool
    {
        return $this->rotation_group_id !== null;
    }
 
    /**
     * Retorna el porcentaje total de actividades en un período específico.
     * Útil para validar que no supere el 100%.
     */
    public function totalPercentageForPeriod(int $periodId): float
    {
        return (float) $this->activities()
            ->where('period_id', $periodId)
            ->where('is_active', true)
            ->sum('percentage');
    }

    /**
     * Retorna el número de estudiantes de esta asignación.
     * Para grupos de rotación, la fuente de verdad es EnrollmentRotationGroup.
     * Para secciones regulares, se cuenta directamente sobre Enrollment.
     */
    public function getStudentsCount(): int
    {
        if ($this->rotation_group_id) {
            // Fuente de verdad: quién pertenece al grupo de rotación
            return $this->rotationGroup
                ->enrollmentRotationGroups()
                ->where('is_active', true)
                ->count();
        }

        return \App\Models\Enrollment::where('section_id', $this->section_id)
            ->where('is_active', true)
            ->count();
    }

    /**
     * Retorna las matrículas (estudiantes) de esta asignación.
     * Soporta tanto grupos de rotación como secciones regulares.
     * Para grupos de rotación, la fuente de verdad es EnrollmentRotationGroup.
     */
    public function getEnrollments()
    {
        if ($this->rotation_group_id) {
            // Fuente de verdad: quién pertenece al grupo de rotación
            $enrollmentIds = $this->rotationGroup
                ->enrollmentRotationGroups()
                ->where('is_active', true)
                ->pluck('enrollment_id');

            return \App\Models\Enrollment::with('student.user')
                ->whereIn('id', $enrollmentIds)
                ->where('is_active', true)
                ->get();
        }

        // Estudiantes de una sección regular
        return \App\Models\Enrollment::with('student.user')
            ->where('section_id', $this->section_id)
            ->where('is_active', true)
            ->get();
    }
}
