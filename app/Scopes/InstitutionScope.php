<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class InstitutionScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        $user = request()->user();
        if ($user) {
            // Si el usuario pertenece a una institución específica, aplicamos el scope
            if ($user->institution_id) {
                $builder->where($model->getTable() . '.institution_id', $user->institution_id);
            }
            // Los super admins (institution_id es null) no entrarán aquí, permitiéndoles ver todo.
        }
    }
}
