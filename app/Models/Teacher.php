<?php

namespace App\Models;

use Database\Factories\TeacherFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Teacher extends Model
{
    use HasFactory, \App\Traits\ScopedByInstitutionRelation;
    //protected $primaryKey = 'teacher_id';
    public $timestamps = false;

    public function getInstitutionPath(): string
    {
        return 'user';
    }

    protected $fillable = [
        'user_id',
        'document',
        'phone',
        'is_active',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'created_at' => 'datetime',
    ];

    // ─── RELACIONES ───────────────────────────────────────────

    /**
     * Relación 1:1 inversa — Un docente pertenece a un usuario.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relación 1:N — Un docente puede dirigir varias secciones.
     */
    public function directedSections()
    {
        return $this->hasMany(Section::class, 'director_teacher_id', 'teacher_id');
    }

    /**
     * Relación 1:N — Un docente puede tener muchas asignaciones académicas.
     */
    public function academicAssignments()
    {
        return $this->hasMany(AcademicAssignment::class, 'teacher_id');
    }

    /**
     * Relación 1:N — Un docente puede registrar observaciones de informe.
     */
    public function reportObservations()
    {
        return $this->hasMany(ReportObservation::class, 'teacher_id');
    }

    /**
     * Relación 1:N — Un docente puede gestionar recuperaciones.
     */
    public function recoveries()
    {
        return $this->hasMany(Recovery::class, 'teacher_id');
    }
}
