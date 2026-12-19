<?php

use App\Http\Controllers\Api\V1\HealthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Asclevia API: all routes live under /api/v1
|--------------------------------------------------------------------------
| Later phases add module route files here (auth, clients, ...).
*/
Route::prefix('v1')->group(function () {
    Route::get('/health', HealthController::class);
});
