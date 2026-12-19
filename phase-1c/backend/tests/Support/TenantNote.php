<?php

namespace Tests\Support;

use App\Modules\Tenants\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/** Test-only tenant-owned model (table is created inside the tests). */
class TenantNote extends Model
{
    use BelongsToTenant;

    protected $table = 'tenant_test_notes';

    protected $fillable = ['body'];
}
