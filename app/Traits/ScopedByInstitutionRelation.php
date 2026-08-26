<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * @mixin \Illuminate\Database\Eloquent\Model
 * @method static \Illuminate\Database\Eloquent\Builder addGlobalScope(string $scope, \Closure $implementation)
 */
trait ScopedByInstitutionRelation
{
    /**
     * Boot the trait and apply the global scope.
     */
    protected static function bootScopedByInstitutionRelation(): void
    {
        static::addGlobalScope('scoped_by_institution_relation', function (Builder $builder) {
            if (Auth::check()) {
                $user = Auth::user();
                if ($user->institution_id) {
                    $model = $builder->getModel();
                    
                    if (method_exists($model, 'getInstitutionPath')) {
                        $path = $model->getInstitutionPath();
                        
                        $builder->whereHas($path, function ($q) use ($user) {
                            $q->where('institution_id', $user->institution_id);
                        });
                        
                        // Filtro aplicado exitosamente
                        return;
                    }
                }
            }

            // FAIL CLOSED: Si no hay usuario, o el usuario no tiene institución,
            // o falta la relación. Bloqueamos cualquier resultado por seguridad.
            // Los procesos globales en CLI deben usar explícitamente:
            // ->withoutGlobalScope('scoped_by_institution_relation')
            $builder->whereRaw('1 = 0');
        });
    }
}
