<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcademicEvent extends Model
{
    use \App\Traits\BelongsToInstitution;

    //protected $primaryKey = 'academic_event_id';
    public $timestamps = false;

    protected $fillable = [
        'institution_id',
        'academic_year_id',
        'created_by',
        'title',
        'description',
        'start_date',
        'end_date',
        'type',
        'is_active',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date'   => 'date',
        'is_active'  => 'boolean',
        'created_at' => 'datetime',
    ];

    // ─── RELACIONES ───────────────────────────────────────────

    /**
     * Relación N:1 — Pertenece a un año académico.
     */
    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    /**
     * Relación N:1 — Fue creado por un usuario.
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

}
