<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use \App\Traits\BelongsToInstitution;

    // protected $primaryKey = 'id'; // Estándar
    public $timestamps = true;

    protected $fillable = [
        'institution_id',
        'enrollment_id',
        'assignment_id',
        'period_id',
        'date',
        'status',
        'observation',
        'recorded_by',
        'updated_by',
    ];

    protected $casts = [
        'date'   => 'date',
        'status' => AttendanceStatus::class,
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

    /**
     * Relación N:1 — Usuario que registró la asistencia.
     */
    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * Relación N:1 — Usuario que actualizó la asistencia.
     */
    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
