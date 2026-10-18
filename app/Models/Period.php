<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Period extends Model
{
    use \App\Traits\BelongsToInstitution;
    //protected $primaryKey = 'period_id';
    public $timestamps = false;

    

    protected $fillable = [
        'institution_id',
        'academic_year_id',
        'name',
        'number',
        'percentage',
        'start_date',
        'end_date',
        'status',
        'is_active',
    ];

    protected $casts = [
        'percentage' => 'decimal:2',
        'start_date' => 'date',
        'end_date'   => 'date',
        'is_active'  => 'boolean',
    ];

    // ─────────────────────────────────────────
    //  SCOPES
    // ─────────────────────────────────────────

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    // ─── RELACIONES ───────────────────────────────────────────

    /**
     * Relación N:1 — Un periodo pertenece a un año académico.
     */
    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    /**
     * Relación 1:N — Un periodo tiene varias actividades.
     */
    public function activities()
    {
        return $this->hasMany(Activity::class, 'period_id');
    }

    /**
     * Relación 1:N — Un periodo tiene varios resultados de periodo.
     */
    public function periodResults()
    {
        return $this->hasMany(PeriodResult::class, 'period_id');
    }

    /**
     * Relación 1:N — Un periodo tiene varias observaciones de informe.
     */
    public function reportObservations()
    {
        return $this->hasMany(ReportObservation::class, 'period_id');
    }

    /**
     * Relación 1:N — Un periodo tiene registros de asistencia.
     */
    public function attendances()
    {
        return $this->hasMany(Attendance::class, 'period_id');
    }

    /**
     * Relación 1:N — Un periodo tiene boletines generados.
     */
    public function reportCards()
    {
        return $this->hasMany(ReportCard::class, 'period_id');
    }

    /**
     * Relación 1:N — Un periodo puede tener varias recuperaciones.
     */
    public function recoveries()
    {
        return $this->hasMany(Recovery::class, 'period_id');
    }

    /**
     * Relación 1:1 — Un periodo puede tener un cierre de periodo.
     */
    public function periodClosing()
    {
        return $this->hasOne(PeriodClosing::class, 'period_id');
    }

    /**
     * Relación 1:N — Un periodo tiene calificaciones de disciplina por periodo.
     */
    public function disciplinePeriodResults()
    {
        return $this->hasMany(DisciplinePeriodResult::class, 'period_id');
    }
}
