<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Institution extends Model
{
    use HasFactory;
    //protected $primaryKey = 'institution_id';
    public $timestamps = false;

    protected $fillable = [
        'name',
        'official_name',
        'slogan',
        'resolution',
        'dane_code',
        'icfes_code',
        'nit',
        'department',
        'city',
        'district',
        'address',
        'phone',
        'email',
        'website',
        'logo_url',
        'logo_public_id',
        'rector_name',
        'report_header',
        'report_footer',
        'primary_color',
        'secondary_color',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    // ─── RELACIONES ───────────────────────────────────────────

    /**
     * Relación 1:N — Una institución gestiona varios años académicos.
     */
    public function academicYears()
    {
        return $this->hasMany(AcademicYear::class, 'institution_id');
    }

}
