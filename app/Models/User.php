<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, \App\Traits\BelongsToInstitution;

    //protected $primaryKey = 'user_id';
    public $timestamps = true;

    protected $fillable = [
        'institution_id',
        'first_name',
        'last_name',
        'email',
        'password_hash',
        'username',
        'is_active',
    ];

    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    /**
     * Accesor para el nombre completo.
     */
    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    // ─── RELACIONES ───────────────────────────────────────────

    /**
     * Relación N:M — Un usuario puede tener múltiples roles.
     */
    public function roles()
    {
        return $this->belongsToMany(
            Role::class,
            'role_users',
            'user_id',
            'role_id',
        )->withTimestamps();
    }

    /**
     * Relación 1:1 — Un usuario puede ser un docente.
     */
    public function teacher()
    {
        return $this->hasOne(Teacher::class, 'user_id');
    }

    /**
     * Relación 1:1 — Un usuario puede ser un estudiante.
     */
    public function student()
    {
        return $this->hasOne(Student::class, 'user_id');
    }

    /**
     * Relación 1:1 — Un usuario puede ser un acudiente.
     */
    public function guardian()
    {
        return $this->hasOne(Guardian::class, 'user_id');
    }

    /**
     * Relación 1:N — Registros de auditoría generados por este usuario.
     */
    public function audits()
    {
        return $this->hasMany(Audit::class, 'user_id');
    }

    /**
     * Relación 1:N — Notas calificadas por este usuario.
     */
    public function gradedGrades()
    {
        return $this->hasMany(Grade::class, 'graded_by', 'user_id');
    }

    /**
     * Relación 1:N — Boletines generados por este usuario.
     */
    public function reportCards()
    {
        return $this->hasMany(ReportCard::class, 'generated_by', 'user_id');
    }

    /**
     * Relación 1:N — Cierres de periodo realizados por este usuario.
     */
    public function periodClosings()
    {
        return $this->hasMany(PeriodClosing::class, 'closed_by', 'user_id');
    }

    /**
     * Relación 1:N — Firmas del usuario.
     */
    public function signatures()
    {
        return $this->hasMany(Signature::class, 'user_id');
    }

    /**
     * Relación 1:N — Eventos académicos creados por este usuario.
     */
    public function academicEvents()
    {
        return $this->hasMany(AcademicEvent::class, 'created_by', 'user_id');
    }



    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password_hash' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Sobrescribir para usar password_hash en lugar de password para la autenticación.
     */
    public function getAuthPassword()
    {
        return $this->password_hash;
    }
    
    /**
     * Get the e-mail address where password reset links are sent.
     */
    public function getEmailForPasswordReset()
    {
        return $this->email;
    }

    /**
     * Verifica si el usuario tiene un rol o uno de varios roles.
     * @param string|array $roleNames
     * @return bool
     */
    public function hasRole(string|array $roleNames): bool
    {
        if (is_array($roleNames)) {
            return $this->roles()->whereIn('name', $roleNames)->exists();
        }
        return $this->roles()->where('name', $roleNames)->exists();
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('ADMINISTRADOR');
    }

    public function isTeacher(): bool
    {
        return $this->teacher !== null;
    }

    public function isStudent(): bool
    {
        return $this->student !== null;
    }

    public function isGuardian(): bool
    {
        return $this->guardian !== null;
    }
}
