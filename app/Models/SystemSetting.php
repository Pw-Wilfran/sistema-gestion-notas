<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    use \App\Traits\BelongsToInstitution;
    //protected $primaryKey = 'setting_id';
    public $timestamps = false;

    protected $fillable = [
        'institution_id',
        'key',
        'value',
        'description',
        'updated_at',
    ];

    protected $casts = [
        'updated_at' => 'datetime',
    ];
}
