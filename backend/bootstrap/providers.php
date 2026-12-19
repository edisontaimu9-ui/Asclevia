<?php

use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    App\Modules\Tenants\TenantServiceProvider::class,
    App\Modules\Authentication\AuthenticationServiceProvider::class,
];
