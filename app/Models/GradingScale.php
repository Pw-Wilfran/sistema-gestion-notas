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

    /**
     * Resuelve la escala correspondiente a un puntaje numérico dentro de una colección o iterable de escalas.
     * Evalúa primero con la precisión oficial configurada ($decimalPlaces) para resolver
     * discontinuidades entre límites discretos (por ejemplo, 3.95 frente a 3.90 y 4.00).
     *
     * @param iterable<GradingScale> $scales
     * @param float|int|null $score
     * @param int $decimalPlaces
     * @return static|null
     */
    public static function matchFromCollection(iterable $scales, float|int|null $score, int $decimalPlaces = 1): ?self
    {
        if ($score === null) {
            return null;
        }

        $numScore = (float) $score;
        $classifiedScore = round($numScore, $decimalPlaces);

        // 1. Coincidencia con el valor clasificado según precisión oficial
        foreach ($scales as $s) {
            if ($classifiedScore >= (float) $s->min_score && $classifiedScore <= (float) $s->max_score) {
                return $s;
            }
        }

        // 2. Fallback a 1 decimal si la precisión del sistema difiere de 1
        if ($decimalPlaces !== 1) {
            $fallbackScore = round($numScore, 1);
            foreach ($scales as $s) {
                if ($fallbackScore >= (float) $s->min_score && $fallbackScore <= (float) $s->max_score) {
                    return $s;
                }
            }
        }

        // 3. Fallback directo con el valor numérico exacto
        foreach ($scales as $s) {
            if ($numScore >= (float) $s->min_score && $numScore <= (float) $s->max_score) {
                return $s;
            }
        }

        return null;
    }

    /**
     * Resuelve la escala correspondiente consultando la base de datos por grading_system_id.
     *
     * @param int $gradingSystemId
     * @param float|int|null $score
     * @param int $decimalPlaces
     * @return static|null
     */
    public static function resolveForScore(int $gradingSystemId, float|int|null $score, int $decimalPlaces = 1): ?self
    {
        if ($score === null) {
            return null;
        }

        $scales = static::where('grading_system_id', $gradingSystemId)->get();

        return static::matchFromCollection($scales, $score, $decimalPlaces);
    }
}
