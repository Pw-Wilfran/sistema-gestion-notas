<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Enums\RecoveryStatus;

class Recovery extends Model
{
    use \App\Traits\BelongsToInstitution;

    //protected $primaryKey = 'recovery_id';
    public $timestamps = false;

    protected $fillable = [
        'institution_id',
        'enrollment_id',
        'assignment_id',
        'period_id',
        'teacher_id',
        'previous_score',
        'recovery_score',
        'final_score',
        'recovery_date',
        'activities_done',
        'achievements',
        'observations',
        'status',
        'attempt_number',
        'created_by',
    ];

    protected $casts = [
        'previous_score' => 'decimal:2',
        'recovery_score' => 'decimal:2',
        'final_score'    => 'decimal:2',
        'recovery_date'  => 'date',
        'created_at'     => 'datetime',
        'attempt_number' => 'integer',
        'status'         => RecoveryStatus::class,
    ];

    // ─── RELACIONES ───────────────────────────────────────────

    /**
     * Relación N:1 — Fue creada por un usuario.
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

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
     * Relación N:1 — Fue gestionada por un docente.
     */
    public function teacher()
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

}
