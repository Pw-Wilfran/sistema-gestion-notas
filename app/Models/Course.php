<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Enums\AcademicStage;

class Course extends Model
{
    use HasFactory;
    use \App\Traits\BelongsToInstitution;
    //protected $primaryKey = 'course_id';
    public $timestamps = false;

    protected $fillable = [
        'institution_id',
        'name',
        'level',
        'academic_stage',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'academic_stage' => AcademicStage::class,
    ];

    // ─── RELACIONES ───────────────────────────────────────────

    /**
     * Relación 1:N — Un grado tiene varias secciones (grupos).
     */
    public function sections()
    {
        return $this->hasMany(Section::class, 'course_id');
    }

    /**
     * Relación 1:N — Un grado tiene varias materias asignadas.
     */
    public function courseSubjects()
    {
        return $this->hasMany(CourseSubject::class, 'course_id');
    }

}
