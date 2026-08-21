<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EnrollmentSubject extends Model
{
    //protected $primaryKey = 'enrollment_subject_id';
    public $timestamps = false;

    protected $fillable = [
        'enrollment_id',
        'course_subject_id',
        'rotation_group_id',
        'period_id',
        'type',
        'status',
        'selected_at',
        'is_active',
    ];

    protected $casts = [
        'selected_at' => 'date',
        'is_active'   => 'boolean',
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
     * Relación N:1 — Puede pertenecer a un grupo de rotación.
     */
    public function rotationGroup()
    {
        return $this->belongsTo(RotationGroup::class, 'rotation_group_id');
    }

    /**
     * Relación N:1 — Pertenece a un período.
     */
    public function period()
    {
        return $this->belongsTo(Period::class, 'period_id');
    }
}
