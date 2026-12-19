<?php

declare(strict_types=1);

namespace App\Modules\Tenants\Concerns;

use App\Modules\Tenants\Exceptions\CrossTenantWriteException;
use App\Modules\Tenants\Exceptions\TenantNotResolvedException;
use App\Modules\Tenants\Models\Organisation;
use App\Modules\Tenants\Scopes\TenantScope;
use App\Modules\Tenants\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Add to every tenant-owned model. The table needs an organisation_id column.
 * Do NOT put organisation_id in $fillable.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope());

        static::creating(function (Model $model): void {
            $context = app(TenantContext::class);

            if ($context->isBypassed()) {
                if ($model->getAttribute('organisation_id') === null) {
                    throw new TenantNotResolvedException('organisation_id must be set explicitly when tenancy is bypassed.');
                }

                return;
            }

            if (! $context->has()) {
                throw new TenantNotResolvedException('No tenant context: cannot create '.$model::class.'.');
            }

            $current = $model->getAttribute('organisation_id');

            if ($current === null) {
                $model->setAttribute('organisation_id', $context->id());
            } elseif ((string) $current !== $context->id()) {
                throw new CrossTenantWriteException('Cannot create a record for another organisation.');
            }
        });

        static::updating(function (Model $model): void {
            if ($model->isDirty('organisation_id')) {
                throw new CrossTenantWriteException('A record cannot be moved to another organisation.');
            }
        });
    }

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class, 'organisation_id');
    }
}
