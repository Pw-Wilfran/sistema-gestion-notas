<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PeriodClosing extends Model
{
    use \App\Traits\BelongsToInstitution;

    // protected $primaryKey = 'id'; // Estándar
    public $timestamps = true;

    protected $fillable = [
        'institution_id',
        'period_id',
        'closed_by',
        'closed_at',
        'grades_closed',
        'recoveries_enabled',
        'observations',
        'total_students',
        'total_results_generated',
    ];

    protected $casts = [
        'closed_at' => 'datetime',
    ];

    // ─── RELACIONES ───────────────────────────────────────────

    /**
     * Relación 1:1 inversa — Pertenece a un periodo.
     */
    public function period()
    {
        return $this->belongsTo(Period::class, 'period_id');
    }

    /**
     * Relación N:1 — Fue cerrado por un usuario.
     */
    public function closedBy()
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
