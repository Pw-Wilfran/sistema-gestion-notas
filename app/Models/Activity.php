<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;



class Activity extends Model
{
    use \App\Traits\BelongsToInstitution;

    // protected $primaryKey = 'id'; // estándar
    public $timestamps = true;

    protected $fillable = [
        'institution_id',
        'assignment_id',
        'period_id',
        'name',
        'type',
        'percentage',
        'max_score',
        'due_date',
        'calculation_type',
        'is_active',
    ];

    protected $casts = [
        'percentage' => 'decimal:2',
        'max_score'  => 'decimal:2',
        'due_date'   => 'date',
        'is_active'  => 'boolean',
    ];

    // ─── RELACIONES ───────────────────────────────────────────

    /**
     * Relación N:1 — Una actividad pertenece a una asignación académica.
     */
    public function assignment()
    {
        return $this->belongsTo(AcademicAssignment::class, 'assignment_id');
    }

    /**
     * Relación N:1 — Una actividad pertenece a un periodo.
     */
    public function period()
    {
        return $this->belongsTo(Period::class, 'period_id');
    }

    /**
     * Relación 1:N — Una actividad tiene varias notas registradas.
     */
    public function grades()
    {
        return $this->hasMany(Grade::class, 'activity_id');
    }

    // ─────────────────────────────────────────
    //  SCOPES
    // ─────────────────────────────────────────
 
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
 
    public function scopeForPeriod(Builder $query, int $periodId): Builder
    {
        return $query->where('period_id', $periodId);
    }
 
    public function scopeForAssignment(Builder $query, int $assignmentId): Builder
    {
        return $query->where('assignment_id', $assignmentId);
    }
 
    // ─────────────────────────────────────────
    //  HELPERS
    // ─────────────────────────────────────────
 
    /**
     * Verifica si la actividad tiene notas registradas.
     * Importante antes de editar/eliminar.
     */
    public function hasGrades(): bool
    {
        return $this->grades()->exists();
    }

}
