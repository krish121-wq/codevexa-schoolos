<?php

namespace App\Scopes;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class SchoolScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $context = app(TenantContext::class);

        if ($context->isBypassed()) {
            return;
        }

        $schoolId = $context->id();

        if ($schoolId !== null) {
            $builder->where($model->qualifyColumn('school_id'), $schoolId);

            return;
        }

        // Fail closed: prevent cross-tenant reads if no school context is active.
        $builder->whereRaw('1 = 0');
    }
}
