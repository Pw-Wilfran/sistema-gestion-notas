<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Guardian extends Model
{
    use HasFactory, \App\Traits\ScopedByInstitutionRelation;
    //protected $primaryKey = 'guardian_id';
    public $timestamps = false;

    public function getInstitutionPath(): string
    {
        return 'user';
    }

    protected $fillable = [
        'user_id',
        'document',
        'relationship',
        'phone',
        'address',
        'is_active',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'created_at' => 'datetime',
    ];

    // ─── RELACIONES ───────────────────────────────────────────

    /**
     * Relación 1:1 inversa — Un acudiente pertenece a un usuario.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relación N:M — Un acudiente puede estar asociado a múltiples estudiantes.
     */
    public function students()
    {
        return $this->belongsToMany(
            Student::class,
            'student_guardians',
            'guardian_id',
            'student_id',
        )->withPivot('id', 'is_primary', 'is_active')
            ->withTimestamps();
    }
}
