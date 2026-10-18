<?php

namespace App\Models;

use App\Traits\BelongsToInstitution;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DisciplinePeriodResult extends Model
{
    use HasFactory, BelongsToInstitution;

    protected $table = 'discipline_period_results';

    protected $fillable = [
        'institution_id',
        'enrollment_id',
        'period_id',
        'teacher_id',
        'score',
    ];

    protected $casts = [
        'score' => 'float',
    ];

    /**
     * Relación N:1 — Pertenece a una matrícula.
     */
    public function enrollment()
    {
        return $this->belongsTo(Enrollment::class, 'enrollment_id');
    }

    /**
     * Relación N:1 — Pertenece a un período académico.
     */
    public function period()
    {
        return $this->belongsTo(Period::class, 'period_id');
    }

    /**
     * Relación N:1 — Docente que registró o actualizó la calificación del período.
     */
    public function teacher()
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

    /**
     * Resuelve dinámicamente la escala institucional correspondiente al puntaje
     * según el sistema de calificación del año lectivo de la matrícula.
     */
    public function resolveGradingScale(): ?GradingScale
    {
        if ($this->score === null) {
            return null;
        }

        $enrollment = $this->enrollment;
        if (!$enrollment) {
            return null;
        }

        $academicYear = $enrollment->academicYear;
        $gradingSystem = $academicYear?->gradingSystem;
        $gradingScales = $gradingSystem?->gradingScales;

        if (!$gradingScales || $gradingScales->isEmpty()) {
            return null;
        }

        $numScore = (float) $this->score;
        $scale = $gradingScales->first(function ($s) use ($numScore) {
            return $numScore >= (float) $s->min_score && $numScore <= (float) $s->max_score;
        });

        if (!$scale) {
            $decimalPlaces = (int) ($gradingSystem->decimal_places ?? 1);
            $rounded = round($numScore, $decimalPlaces);
            $scale = $gradingScales->first(function ($s) use ($rounded) {
                return $rounded >= (float) $s->min_score && $rounded <= (float) $s->max_score;
            });
        }

        return $scale;
    }
}
