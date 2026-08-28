<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinalSubjectResult extends Model
{
    use \App\Traits\BelongsToInstitution;

    //protected $primaryKey = 'final_subject_result_id';
    public $timestamps = false; // Migration already uses useCurrent(), so we don't need auto-updated timestamps

    protected $fillable = [
        'institution_id',
        'enrollment_id',
        'course_subject_id',
        'grading_scale_id',
        'final_average',
        'approval_status',
        'ranking_position',
        'periods_failed',
        'is_failed',
    ];

    protected $casts = [
        'final_average' => 'float',
        'is_failed'     => 'boolean',
        'created_at'    => 'datetime',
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
