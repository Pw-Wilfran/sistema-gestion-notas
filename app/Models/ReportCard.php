<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportCard extends Model
{
    //protected $primaryKey = 'report_card_id';
    public $timestamps = true;

    protected $fillable = [
        'enrollment_id',
        'period_id',
        'generated_by',
        'generated_at',
        'report_path',
        'report_type',
        'status',
        'generated_seconds',
        'file_size',
        'checksum',
    ];

    protected $casts = [
        'generated_at' => 'datetime',
    ];

    // ─── RELACIONES ───────────────────────────────────────────

    /**
     * Relación N:1 — Pertenece a una matrícula.
     */
    public function enrollment()
    {
        return $this->belongsTo(Enrollment::class, 'enrollment_id');
    }

    /**
     * Relación N:1 — Puede pertenecer a un periodo (null = boletin final).
     */
    public function period()
    {
        return $this->belongsTo(Period::class, 'period_id');
    }

    /**
     * Relación N:1 — Fue generado por un usuario.
     */
    public function generatedBy()
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

}
