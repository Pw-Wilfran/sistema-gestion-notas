<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradingSystem extends Model
{
    use \App\Traits\BelongsToInstitution;
    //protected $primaryKey = 'grading_system_id';
    public $timestamps = false;

    protected $fillable = [
        'institution_id',
        'name',
        'type',
        'min_value',
        'max_value',
        'passing_score',
        'decimal_places',
        'is_active',
    ];

    protected $casts = [
        'min_value'     => 'decimal:2',
        'max_value'     => 'decimal:2',
        'passing_score' => 'decimal:2',
        'is_active'     => 'boolean',
    ];

    // ─── RELACIONES ───────────────────────────────────────────

    /**
     * Relación 1:N — Un sistema de calificación tiene varias escalas.
     */
    public function gradingScales()
    {
        return $this->hasMany(GradingScale::class, 'grading_system_id');
    }

    /**
     * Relación 1:N — Un sistema de calificación se aplica en varios años académicos.
     */
    public function academicYears()
    {
        return $this->hasMany(AcademicYear::class, 'grading_system_id');
    }
}
