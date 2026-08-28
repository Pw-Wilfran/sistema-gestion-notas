<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Area extends Model
{
    use HasFactory, \App\Traits\BelongsToInstitution;
    //protected $primaryKey = 'area_id';
    public $timestamps = false;

    protected $fillable = [
        'institution_id',
        'name',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // ─── RELACIONES ───────────────────────────────────────────

    /**
     * Relación 1:N — Un área tiene varias materias.
     */
    public function subjects()
    {
        return $this->hasMany(Subject::class, 'area_id');
    }

}
