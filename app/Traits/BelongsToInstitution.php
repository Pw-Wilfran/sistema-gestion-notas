<?php

namespace App\Traits;

use App\Scopes\InstitutionScope;
use Illuminate\Support\Facades\Auth;

/**
 * @mixin \Illuminate\Database\Eloquent\Model
 * @method static void addGlobalScope(\Illuminate\Database\Eloquent\Scope|\Closure|string $scope, \Closure $implementation = null)
 * @method static void creating(\Closure|string|array $callback)
 * @method static void updating(\Closure|string|array $callback)
 */
trait BelongsToInstitution
{
    /**
     * Boot the trait and apply the global scope.
     */
    protected static function bootBelongsToInstitution(): void
    {
        static::addGlobalScope(new InstitutionScope);

        static::creating(function ($model) {
            $user = Auth::user();
            if ($user && $user->institution_id) {
                // Si el modelo no tiene institution_id, o si el cliente lo envió en el request HTTP,
                // forzar siempre el tenant del usuario autenticado (nunca confiar en el cliente).
                if (empty($model->institution_id) || (request() && request()->has('institution_id'))) {
                    $model->institution_id = $user->institution_id;
                }
            }
        });

        static::updating(function ($model) {
            $user = Auth::user();
            if ($user && $user->institution_id) {
                // Impedir cualquier intento de transferir el registro a otra institución
                if ($model->isDirty('institution_id')) {
                    $model->institution_id = $model->getOriginal('institution_id') ?? $user->institution_id;
                }
            }
        });
    }

    /**
     * Define the relationship with the Institution.
     */
    public function institution()
    {
        return $this->belongsTo(\App\Models\Institution::class);
    }
}
