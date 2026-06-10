<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    public $timestamps = true;

    protected $fillable = [
        'name',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // ─── RELACIONES ───────────────────────────────────────────

    /**
     * Relación N:M — Un rol puede pertenecer a muchos usuarios.
     */
    public function users()
    {
        return $this->belongsToMany(
            User::class,
            'role_users',
            'role_id',
            'user_id',
        )->withTimestamps();
    }
}
