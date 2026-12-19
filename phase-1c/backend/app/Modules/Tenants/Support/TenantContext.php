<?php

declare(strict_types=1);

namespace App\Modules\Tenants\Support;

use App\Modules\Tenants\Models\Organisation;
use Closure;

/**
 * Holds the organisation the current request / job is acting for.
 * Registered as a singleton. Fail-closed: with no tenant set, tenant-scoped
 * queries return nothing and tenant-scoped writes throw.
 */
final class TenantContext
{
    private ?string $organisationId = null;

    private int $bypassDepth = 0;

    public function set(Organisation|string $organisation): void
    {
        $this->organisationId = $organisation instanceof Organisation ? (string) $organisation->getKey() : $organisation;
    }

    public function id(): ?string
    {
        return $this->organisationId;
    }

    public function has(): bool
    {
        return $this->organisationId !== null;
    }

    public function clear(): void
    {
        $this->organisationId = null;
    }

    public function isBypassed(): bool
    {
        return $this->bypassDepth > 0;
    }

    /** Run a callback as another tenant, then restore the previous one. */
    public function run(Organisation|string $organisation, Closure $callback): mixed
    {
        $previous = $this->organisationId;
        $this->set($organisation);

        try {
            return $callback();
        } finally {
            $this->organisationId = $previous;
        }
    }

    /**
     * Explicitly bypass tenant scoping (platform admin tooling, migrations, tests).
     * Never use in normal request code paths.
     */
    public function withoutTenancy(Closure $callback): mixed
    {
        $this->bypassDepth++;

        try {
            return $callback();
        } finally {
            $this->bypassDepth--;
        }
    }
}
