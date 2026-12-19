<?php

use App\Modules\Authentication\Http\Controllers\AuthController;
use App\Modules\Authentication\Http\Controllers\EmailVerificationController;
use App\Modules\Authentication\Http\Controllers\PasswordController;
use App\Modules\Tenants\Http\Middleware\SetTenantFromUser;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:register');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::post('forgot-password', [PasswordController::class, 'forgot'])->middleware('throttle:forgot-password');
    Route::post('reset-password', [PasswordController::class, 'reset'])->middleware('throttle:reset-password');

    // Opened from the email link; the signature proves the link is genuine and unexpired.
    Route::get('email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:verification'])
        ->name('verification.verify');

    Route::middleware(['auth:sanctum', SetTenantFromUser::class])->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('logout-all', [AuthController::class, 'logoutAll']);
        Route::post('email/resend', [EmailVerificationController::class, 'resend'])->middleware('throttle:verification');
    });
});
