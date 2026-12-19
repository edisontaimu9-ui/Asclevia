<?php

declare(strict_types=1);

namespace App\Modules\Authentication;

use Illuminate\Auth\Notifications\ResetPassword;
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

        // Password reset emails link to the frontend, which then calls POST /auth/reset-password.
        ResetPassword::createUrlUsing(fn ($user, string $token): string => config('asclevia.frontend_url')
            .'/reset-password?token='.$token.'&email='.urlencode($user->getEmailForPasswordReset()));

        $byEmailAndIp = fn (Request $request) => Limit::perMinute(5)
            ->by(Str::lower((string) $request->input('email')).'|'.$request->ip());

        RateLimiter::for('login', $byEmailAndIp);
        RateLimiter::for('forgot-password', $byEmailAndIp);
        RateLimiter::for('register', fn (Request $request) => Limit::perMinute(5)->by((string) $request->ip()));
        RateLimiter::for('reset-password', fn (Request $request) => Limit::perMinute(10)->by((string) $request->ip()));
        RateLimiter::for('verification', fn (Request $request) => Limit::perMinute(6)
            ->by($request->user()?->getAuthIdentifier() ?? $request->ip()));
    }
}
