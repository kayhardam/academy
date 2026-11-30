<?php

namespace App\Models\Scopes;

use App\Models\Exercise;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Leaves archived exercises out of every query, relations included.
 * Exercise::withoutGlobalScope(NotArchivedScope::class) sees them all.
 *
 * @implements Scope<Exercise>
 */
class NotArchivedScope implements Scope
{
    /**
     * @param  Builder<covariant Exercise>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        $builder->whereNull($model->qualifyColumn('archived_at'));
    }
}
