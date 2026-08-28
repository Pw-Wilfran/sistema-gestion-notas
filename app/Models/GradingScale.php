<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class GradingScale extends Model
{
    use \App\Traits\BelongsToInstitution;

    //protected $primaryKey = 'grading_system_id';
    public $timestamps = false;

    protected $fillable = [
        'institution_id',
        'grading_system_id',
        'name',
        'abbreviation',
        'min_score',
        'max_score',
        'numeric_equivalent',
        'is_passing',
    ];

    protected $casts = [
        'min_score'          => 'decimal:2',
        'max_score'          => 'decimal:2',
        'numeric_equivalent' => 'decimal:2',
        'is_passing'         => 'boolean',
    ];

    // ─────────────────────────────────────────
    //  SCOPES
    // ─────────────────────────────────────────

    public function scopeActive(Builder $query): Builder
    {
        // Nota: GradingScale no tiene columna is_active en la migración,
        // pero podemos agregarla o simplemente no usar este scope aquí si no existe.
        // Revisando la migración 2026_05_25_200006_create_grading_scales_table.php:
        // no tiene is_active.
        return $query; 
    }

    // ─── RELACIONES ───────────────────────────────────────────

    /**
     * Relación N:1 — Una escala pertenece a un sistema de calificación.
     */
    public function gradingSystem()
    {
        return $this->belongsTo(GradingSystem::class, 'grading_system_id');
    }
}
