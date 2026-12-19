<?php

declare(strict_types=1);

namespace App\Modules\Authentication;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

final class AuthenticationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Sanctum tokens must not live forever in a healthcare system.
        if (config('sanctum.expiration') === null) {
            config(['sanctum.expiration' => config('asclevia.token_expiration_minutes', 720)]);
        }

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)
            ->by(Str::lower((string) $request->input('email')).'|'.$request->ip()));

        RateLimiter::for('register', fn (Request $request) => Limit::perMinute(5)->by((string) $request->ip()));
    }
}
