<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EnrollmentRotationGroup extends Model
{
    public $timestamps = true;

    protected $fillable = [
        'enrollment_id',
        'rotation_group_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // ─── RELACIONES ───────────────────────────────────────────

    public function enrollment()
    {
        return $this->belongsTo(Enrollment::class, 'enrollment_id');
    }

    public function rotationGroup()
    {
        return $this->belongsTo(RotationGroup::class, 'rotation_group_id');
    }
}
