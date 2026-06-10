<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Grade extends Model
{
    // protected $primaryKey = 'id'; // Estándar
    public $timestamps = true;

    protected $fillable = [
        'enrollment_id',
        'activity_id',
        'course_subject_id',
        'graded_by',
        'value',
    ];

    protected $casts = [
        'value'      => 'float',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // ─── RELACIONES ───────────────────────────────────────────

    /**
     * Relación N:1 — Una nota pertenece a una matrícula (estudiante).
     */
    public function enrollment()
    {
        return $this->belongsTo(Enrollment::class, 'enrollment_id');
    }

    /**
     * Relación N:1 — Una nota pertenece a una actividad.
     */
    public function activity()
    {
        return $this->belongsTo(Activity::class, 'activity_id');
    }

    /**
     * Relación N:1 — Pertenece a una materia-grado.
     */
    public function courseSubject()
    {
        return $this->belongsTo(CourseSubject::class, 'course_subject_id');
    }

    /**
     * Relación N:1 — Fue calificada por un usuario.
     */
    public function teacher()
    {
        return $this->belongsTo(User::class, 'graded_by');
    }
}
