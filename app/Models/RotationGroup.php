<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RotationGroup extends Model
{
    use \App\Traits\ScopedByInstitutionRelation;
    //protected $primaryKey = 'rotation_group_id';
    public $timestamps = true;

    public function getInstitutionPath(): string
    {
        return 'section.academicYear';
    }

    protected $fillable = [
        'section_id',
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

    // Eliminado: academicYear() porque ahora depende de Section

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
     * Relación 1:N — Pertenece a varias matrículas.
     */
    public function enrollmentRotationGroups()
    {
        return $this->hasMany(EnrollmentRotationGroup::class, 'rotation_group_id');
    }

}
