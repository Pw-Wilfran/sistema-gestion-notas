<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class AcademicYear extends Model
{
    use HasFactory;
    use \App\Traits\BelongsToInstitution;
    //protected $primaryKey = 'academic_year_id';
    public $timestamps = false;

    protected $fillable = [
        'grading_system_id',
        'institution_id',
        'year',
        'status',
        'start_date',
        'end_date',
        'is_active',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date'   => 'date',
        'is_active'  => 'boolean',
    ];

    // ─── RELACIONES ───────────────────────────────────────────

    /**
     * Relación N:1 — Un año académico pertenece a un sistema de calificación.
     */
    public function gradingSystem()
    {
        return $this->belongsTo(GradingSystem::class, 'grading_system_id');
    }

    // La relación institution() es proveída por el trait BelongsToInstitution

    /**
     * Relación 1:N — Un año académico tiene varios periodos.
     */
    public function periods()
    {
        return $this->hasMany(Period::class, 'academic_year_id');
    }

    /**
     * Relación 1:N — Un año académico tiene varias secciones.
     */
    public function sections()
    {
        return $this->hasMany(Section::class, 'academic_year_id');
    }

    /**
     * Relación 1:N — Un año académico tiene varias matrículas.
     */
    public function enrollments()
    {
        return $this->hasMany(Enrollment::class, 'academic_year_id');
    }

    /**
     * Relación 1:N — Un año académico tiene varias asignaciones académicas.
     */
    public function academicAssignments()
    {
        return $this->hasMany(AcademicAssignment::class, 'academic_year_id');
    }

    /**
     * Relación 1:N — Un año académico tiene varios grupos de rotación.
     */
    public function rotationGroups()
    {
        return $this->hasMany(RotationGroup::class, 'academic_year_id');
    }

    /**
     * Relación 1:N — Un año académico tiene varios eventos académicos.
     */
    public function academicEvents()
    {
        return $this->hasMany(AcademicEvent::class, 'academic_year_id');
    }

}
