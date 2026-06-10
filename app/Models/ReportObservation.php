<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportObservation extends Model
{
    // El PK estándar es 'id'
    public $timestamps = false; // Solo tiene created_at en la migración

    protected $fillable = [
        'enrollment_id',
        'period_id',
        'teacher_id',
        'course_subject_id',
        'type',
        'observation',
    ];

    protected $casts = [
        'created_at' => 'datetime',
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
     * Relación N:1 — Fue escrita por un docente.
     */
    public function teacher()
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

    /**
     * Relación N:1 — Puede pertenecer a una materia-grado (nullable).
     */
    public function courseSubject()
    {
        return $this->belongsTo(CourseSubject::class, 'course_subject_id');
    }
}
