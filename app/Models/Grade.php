<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Grade extends Model
{
    use \App\Traits\BelongsToInstitution;

    // protected $primaryKey = 'id'; // Estándar
    public $timestamps = true;

    protected $fillable = [
        'institution_id',
        'enrollment_id',
        'activity_id',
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
     * Relación N:1 — Fue calificada por un usuario.
     */
    public function teacher()
    {
        return $this->belongsTo(User::class, 'graded_by');
    }
}
