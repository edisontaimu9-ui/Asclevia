<?php

declare(strict_types=1);

namespace App\Modules\Tenants\Enums;

enum OrganisationStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
}
