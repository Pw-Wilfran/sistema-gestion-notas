<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PeriodResult extends Model
{
    use \App\Traits\BelongsToInstitution;

    // protected $primaryKey = 'id'; // Estándar
    public $timestamps = true;

    protected $fillable = [
        'institution_id',
        'enrollment_id',
        'period_id',
        'course_subject_id',
        'grading_scale_id',
        'subject_average',
        'approval_status',
    ];

    protected $casts = [
        'subject_average' => 'float',
    ];

    // ─── RELACIONES ───────────────────────────────────────────

    /**
     * Relación N:1 — Pertenece a una matrícula.
     */
    public function enrollment()
    {
        return $this->belongsTo(Enrollment::class, 'enrollment_id');
    }

    /**
     * Relación N:1 — Pertenece a un periodo.
     */
    public function period()
    {
        return $this->belongsTo(Period::class, 'period_id');
    }

    /**
     * Relación N:1 — Pertenece a una materia-grado.
     */
    public function courseSubject()
    {
        return $this->belongsTo(CourseSubject::class, 'course_subject_id');
    }

    /**
     * Relación N:1 — Clasificado por una escala de calificación.
     */
    public function gradingScale()
    {
        return $this->belongsTo(GradingScale::class, 'grading_scale_id');
    }
}
