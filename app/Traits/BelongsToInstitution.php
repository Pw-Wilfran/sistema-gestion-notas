<?php

namespace App\Traits;

use App\Scopes\InstitutionScope;
use Illuminate\Support\Facades\Auth;

/**
 * @mixin \Illuminate\Database\Eloquent\Model
 * @method static void addGlobalScope(\Illuminate\Database\Eloquent\Scope|\Closure|string $scope, \Closure $implementation = null)
 * @method static void creating(\Closure|string|array $callback)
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
            if (Auth::check()) {
                $user = Auth::user();
                if ($user->institution_id && empty($model->institution_id)) {
                    $model->institution_id = $user->institution_id;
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
