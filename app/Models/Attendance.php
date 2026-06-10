<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    // protected $primaryKey = 'id'; // Estándar
    public $timestamps = true;

    protected $fillable = [
        'enrollment_id',
        'assignment_id',
        'period_id',
        'date',
        'status',
        'observation',
    ];

    protected $casts = [
        'date'   => 'date',
        'status' => 'string', // ENUM: PRESENT, ABSENT, LATE, JUSTIFIED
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
     * Relación N:1 — Pertenece a una asignación académica.
     */
    public function assignment()
    {
        return $this->belongsTo(AcademicAssignment::class, 'assignment_id');
    }

    /**
     * Relación N:1 — Pertenece a un periodo.
     */
    public function period()
    {
        return $this->belongsTo(Period::class, 'period_id');
    }
}
