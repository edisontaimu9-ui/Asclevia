<?php

declare(strict_types=1);

namespace App\Modules\Tenants\Scopes;

use App\Modules\Tenants\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

final class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $context = app(TenantContext::class);

        if ($context->isBypassed()) {
            return;
        }

        if (! $context->has()) {
            $builder->whereRaw('1 = 0'); // fail closed: no tenant, no data

            return;
        }

        $builder->where($model->qualifyColumn('organisation_id'), $context->id());
    }
}
