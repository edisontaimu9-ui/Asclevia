<?php

declare(strict_types=1);

namespace App\Modules\Tenants\Models;

use App\Modules\Tenants\Enums\OrganisationStatus;
use Database\Factories\OrganisationFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A tenant (practice / clinic). This model itself is NOT tenant-scoped.
 */
class Organisation extends Model
{
    use HasFactory, HasUlids, SoftDeletes;

    protected $fillable = [
        'name', 'slug', 'email', 'phone', 'address',
        'country', 'timezone', 'branding', 'settings', 'status',
    ];

    protected $attributes = [
        'status' => 'active',
        'country' => 'MW',
        'timezone' => 'Africa/Blantyre',
    ];

    protected function casts(): array
    {
        return [
            'branding' => 'array',
            'settings' => 'array',
            'status' => OrganisationStatus::class,
        ];
    }

    public function isActive(): bool
    {
        return $this->status === OrganisationStatus::Active;
    }

    protected static function newFactory(): OrganisationFactory
    {
        return OrganisationFactory::new();
    }
}
