<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinalResult extends Model
{
    use \App\Traits\BelongsToInstitution;

    //protected $primaryKey = 'final_result_id';
    public $timestamps = false;

    protected $fillable = [
        'institution_id',
        'enrollment_id',
        'grading_scale_id',
        'final_average',
        'final_status',
        'ranking_position',
        'is_promoted',
        'failed_subjects',
    ];

    protected $casts = [
        'final_average' => 'float',
        'is_promoted'   => 'boolean',
    ];

    // ─── RELACIONES ───────────────────────────────────────────

    /**
     * Relación 1:1 inversa — Un resultado final pertenece a una matrícula.
     */
    public function enrollment()
    {
        return $this->belongsTo(Enrollment::class, 'enrollment_id');
    }

    /**
     * Relación N:1 — Clasificado por una escala de calificación.
     */
    public function gradingScale()
    {
        return $this->belongsTo(GradingScale::class, 'grading_scale_id');
    }

}
