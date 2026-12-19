<?php

declare(strict_types=1);

namespace App\Modules\Tenants;

use App\Modules\Tenants\Support\TenantContext;
use Illuminate\Queue\Events\Looping;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

final class TenantServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TenantContext::class);
    }

    public function boot(): void
    {
        // Queue workers are long-lived: never let one job's tenant leak into the next.
        Event::listen(Looping::class, fn () => $this->app->make(TenantContext::class)->clear());
    }
}
