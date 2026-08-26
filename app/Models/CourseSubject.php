<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class CourseSubject extends Model
{
    use \App\Traits\ScopedByInstitutionRelation;
    //protected $primaryKey = 'course_subject_id';
    public $timestamps = false;

    public function getInstitutionPath(): string
    {
        return 'course';
    }

    protected $fillable = [
        'course_id',
        'subject_id',
        'weekly_hours',
        'annual_hours',
        'passing_score',
        'is_required',
        'is_active',
    ];

    protected $casts = [
        'passing_score' => 'decimal:2',
        'is_required'   => 'boolean',
        'is_active'     => 'boolean',
    ];

    // ─────────────────────────────────────────
    //  SCOPES
    // ─────────────────────────────────────────

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    // ─── RELACIONES ───────────────────────────────────────────

    /**
     * Relación N:1 — Pertenece a un grado.
     */
    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    /**
     * Relación N:1 — Pertenece a una materia.
     */
    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    /**
     * Relación 1:N — Una materia-grado tiene varias asignaciones académicas.
     */
    public function academicAssignments()
    {
        return $this->hasMany(AcademicAssignment::class, 'course_subject_id');
    }

    /**
     * Relación 1:N — Tiene varios grupos de materias en rotación.
     */
    public function rotationGroupSubjects()
    {
        return $this->hasMany(RotationGroupSubject::class, 'course_subject_id');
    }

    /**
     * Relación 1:N — Tiene varias inscripciones de materia (electivas).
     */
    public function enrollmentSubjects()
    {
        return $this->hasMany(EnrollmentSubject::class, 'course_subject_id');
    }

    /**
     * Relación 1:N — Tiene varios resultados de periodo.
     */
    public function periodResults()
    {
        return $this->hasMany(PeriodResult::class, 'course_subject_id');
    }

    /**
     * Relación 1:N — Tiene varios resultados finales por materia.
     */
    public function finalSubjectResults()
    {
        return $this->hasMany(FinalSubjectResult::class, 'course_subject_id');
    }

    /**
     * Relación 1:N — Tiene varias recuperaciones.
     */
    public function recoveries()
    {
        return $this->hasMany(Recovery::class, 'course_subject_id');
    }

    /**
     * Relación 1:N — Tiene varias observaciones de informe.
     */
    public function reportObservations()
    {
        return $this->hasMany(ReportObservation::class, 'course_subject_id');
    }

    /**
     * Relación 1:N — Tiene varias notas registradas.
     */
    public function grades()
    {
        return $this->hasMany(Grade::class, 'course_subject_id');
    }

}
