<?php

declare(strict_types=1);

namespace App\Modules\Tenants\Exceptions;

use RuntimeException;

/** Thrown when code tries to write a record into, or move it to, another tenant. */
final class CrossTenantWriteException extends RuntimeException
{
}
