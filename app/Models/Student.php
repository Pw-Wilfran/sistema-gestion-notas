<?php

namespace App\Models;

use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use HasFactory, \App\Traits\ScopedByInstitutionRelation;
    //protected $primaryKey = 'student_id';
    public $timestamps = false;

    public function getInstitutionPath(): string
    {
        return 'user';
    }

    protected $fillable = [
        'user_id',
        'document',
        'birth_date',
        'phone',
        'address',
        'is_active',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'is_active'  => 'boolean',
        'created_at' => 'datetime',
    ];

    // ─── RELACIONES ───────────────────────────────────────────

    /**
     * Relación 1:1 inversa — Un estudiante pertenece a un usuario.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
 
    /**
     * Relación N:M — Un estudiante puede tener varios acudientes.
     */
    public function guardians()
    {
        return $this->belongsToMany(
            Guardian::class,
            'student_guardians',
            'student_id',
            'guardian_id',
        )->withPivot('id', 'is_primary', 'is_active')
         ->withTimestamps();
    }

    /**
     * Relación 1:N — Un estudiante puede tener varias matrículas (por año).
     */
    public function enrollments()
    {
        return $this->hasMany(Enrollment::class, 'student_id');
    }
}
