<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Enrollment extends Model
{
    use \App\Traits\BelongsToInstitution;
    //protected $primaryKey = 'enrollment_id';
    public $timestamps = false;

    

    protected $fillable = [
        'institution_id',
        'student_id',
        'section_id',
        'academic_year_id',
        'status',
        'enrollment_date',
        'observations',
        'list_number',
        'is_active',
    ];

    protected $casts = [
        'enrollment_date' => 'date',
        'observations'    => 'string',
        'is_active'       => 'boolean',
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
     * Relación N:1 — Una matrícula pertenece a un estudiante.
     */
    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * Relación N:1 — Una matrícula pertenece a una sección.
     */
    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    /**
     * Relación N:1 — Una matrícula pertenece a un año académico.
     */
    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    /**
     * Relación 1:N — Una matrícula tiene varias materias inscritas (electivas).
     */
    public function enrollmentSubjects()
    {
        return $this->hasMany(EnrollmentSubject::class, 'enrollment_id');
    }

    /**
     * Relación 1:N — Una matrícula tiene varias notas.
     */
    public function grades()
    {
        return $this->hasMany(Grade::class, 'enrollment_id');
    }

    /**
     * Relación 1:N — Una matrícula tiene registros de asistencia.
     */
    public function attendances()
    {
        return $this->hasMany(Attendance::class, 'enrollment_id');
    }

    /**
     * Relación 1:N — Una matrícula tiene varios resultados de periodo.
     */
    public function periodResults()
    {
        return $this->hasMany(PeriodResult::class, 'enrollment_id');
    }

    /**
     * Relación 1:1 — Una matrícula tiene un resultado final anual.
     */
    public function finalResult()
    {
        return $this->hasOne(FinalResult::class, 'enrollment_id');
    }

    /**
     * Relación 1:1 — Calificación independiente de disciplina anual.
     */
    public function disciplineResult()
    {
        return $this->hasOne(DisciplineResult::class, 'enrollment_id');
    }

    /**
     * Relación 1:N — Calificaciones de disciplina por período.
     */
    public function disciplinePeriodResults()
    {
        return $this->hasMany(DisciplinePeriodResult::class, 'enrollment_id');
    }

    /**
     * Relación 1:N — Una matrícula tiene resultados finales por materia.
     */
    public function finalSubjectResults()
    {
        return $this->hasMany(FinalSubjectResult::class, 'enrollment_id');
    }

    /**
     * Relación 1:N — Una matrícula puede tener varias recuperaciones.
     */
    public function recoveries()
    {
        return $this->hasMany(Recovery::class, 'enrollment_id');
    }

    /**
     * Relación 1:N — Una matrícula tiene varias observaciones de informe.
     */
    public function reportObservations()
    {
        return $this->hasMany(ReportObservation::class, 'enrollment_id');
    }

    /**
     * Relación 1:N — Una matrícula tiene varios boletines generados.
     */
    public function reportCards()
    {
        return $this->hasMany(ReportCard::class, 'enrollment_id');
    }

    /**
     * Relación 1:N — Una matrícula pertenece a varios grupos de rotación.
     */
    public function enrollmentRotationGroups()
    {
        return $this->hasMany(EnrollmentRotationGroup::class, 'enrollment_id');
    }

    // ─────────────────────────────────────────
    //  MÉTODOS DE NEGOCIO
    // ─────────────────────────────────────────

    /**
     * Determina si la matrícula estuvo vigente dentro del período académico especificado.
     *
     * Regla de negocio:
     * - enrollment_date <= period.end_date -> true
     * - enrollment_date >  period.end_date -> false
     *
     * @param Period $period
     * @return bool
     */
    public function wasEnrolledInPeriod(Period $period): bool
    {
        if (! $this->enrollment_date || ! $period->end_date) {
            return false;
        }

        $enrollmentDate = $this->enrollment_date instanceof \DateTimeInterface
            ? $this->enrollment_date->format('Y-m-d')
            : substr((string) $this->enrollment_date, 0, 10);

        $periodEndDate = $period->end_date instanceof \DateTimeInterface
            ? $period->end_date->format('Y-m-d')
            : substr((string) $period->end_date, 0, 10);

        return $enrollmentDate <= $periodEndDate;
    }

}
