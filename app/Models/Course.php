<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    //protected $primaryKey = 'course_id';
    public $timestamps = false;

    protected $fillable = [
        'name',
        'level',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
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
