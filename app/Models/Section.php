<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use App\Enums\SectionShift;

class Section extends Model
{
    use HasFactory;
    use \App\Traits\BelongsToInstitution;
    //protected $primaryKey = 'section_id';
    public $timestamps = false;

    

    protected $fillable = [
        'institution_id',
        'course_id',
        'academic_year_id',
        'director_teacher_id',
        'name',
        'classroom',
        'capacity',
        'academic_program',
        'shift',
        'is_active',
    ];

    protected $casts = [
        'capacity'  => 'integer',
        'is_active' => 'boolean',
        'shift'     => SectionShift::class,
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
     * Relación N:1 — Una sección pertenece a un grado.
     */
    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    /**
     * Relación N:1 — Una sección pertenece a un año académico.
     */
    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    /**
     * Relación N:1 — Una sección puede tener un docente director.
     */
    public function directorTeacher()
    {
        return $this->belongsTo(Teacher::class, 'director_teacher_id');
    }

    /**
     * Relación 1:N — Una sección tiene varias matrículas.
     */
    public function enrollments()
    {
        return $this->hasMany(Enrollment::class, 'section_id');
    }

    /**
     * Relación 1:N — Una sección tiene varias asignaciones académicas.
     */
    public function academicAssignments()
    {
        return $this->hasMany(AcademicAssignment::class, 'section_id');
    }

    /**
     * Relación 1:N — Una sección tiene varios grupos de rotación.
     */
    public function rotationGroups()
    {
        return $this->hasMany(RotationGroup::class, 'section_id');
    }

}
