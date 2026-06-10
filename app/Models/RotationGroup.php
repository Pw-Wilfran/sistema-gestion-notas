<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RotationGroup extends Model
{
    //protected $primaryKey = 'rotation_group_id';
    public $timestamps = false;

    protected $fillable = [
        'section_id',
        'academic_year_id',
        'name',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // ─── RELACIONES ───────────────────────────────────────────

    /**
     * Relación N:1 — Un grupo de rotación pertenece a una sección.
     */
    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    /**
     * Relación N:1 — Pertenece a un año académico.
     */
    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    /**
     * Relación 1:N — Un grupo de rotación tiene varias materias asignadas.
     */
    public function rotationGroupSubjects()
    {
        return $this->hasMany(RotationGroupSubject::class, 'rotation_group_id');
    }

    /**
     * Relación 1:N — Un grupo de rotación puede tener varias asignaciones académicas.
     */
    public function academicAssignments()
    {
        return $this->hasMany(AcademicAssignment::class, 'rotation_group_id');
    }

    /**
     * Relación 1:N — Tiene varias inscripciones de materia.
     */
    public function enrollmentSubjects()
    {
        return $this->hasMany(EnrollmentSubject::class, 'rotation_group_id');
    }

}
