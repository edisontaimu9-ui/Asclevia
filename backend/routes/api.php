<?php

use App\Http\Controllers\Api\V1\HealthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Asclevia API: all routes live under /api/v1
|--------------------------------------------------------------------------
| Each module keeps its routes in routes/api/<module>.php and is required here.
*/
Route::prefix('v1')->group(function () {
    Route::get('/health', HealthController::class);

    require __DIR__.'/api/auth.php';
});
