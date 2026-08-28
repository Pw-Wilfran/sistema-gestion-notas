<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Subject extends Model
{
    use HasFactory, \App\Traits\BelongsToInstitution;
    //protected $primaryKey = 'subject_id';
    public $timestamps = false;

    

    protected $fillable = [
        'institution_id',
        'area_id',
        'name',
        'code',
        'description',
        'course_type',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // ─── RELACIONES ───────────────────────────────────────────

    /**
     * Relación N:1 — Una materia pertenece a un área.
     */
    public function area()
    {
        return $this->belongsTo(Area::class, 'area_id');
    }

    /**
     * Relación 1:N — Una materia puede estar asignada a varios grados.
     */
    public function courseSubjects()
    {
        return $this->hasMany(CourseSubject::class, 'subject_id');
    }
}
