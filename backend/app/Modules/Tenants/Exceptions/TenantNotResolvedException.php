<?php

declare(strict_types=1);

namespace App\Modules\Tenants\Exceptions;

use RuntimeException;

/** Thrown when tenant-owned data is written without a tenant context. */
final class TenantNotResolvedException extends RuntimeException
{
}
