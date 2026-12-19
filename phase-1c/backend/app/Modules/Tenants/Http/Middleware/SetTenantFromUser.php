<?php

declare(strict_types=1);

namespace App\Modules\Tenants\Http\Middleware;

use App\Modules\Tenants\Models\Organisation;
use App\Modules\Tenants\Support\TenantContext;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the tenant from the authenticated user's organisation.
 * Must run AFTER authentication. Users with no organisation (platform staff)
 * get no tenant, so tenant-scoped data stays invisible to them by default.
 */
final class SetTenantFromUser
{
    public function __construct(private readonly TenantContext $tenant)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->organisation_id !== null) {
            $organisation = Organisation::find($user->organisation_id);

            if ($organisation === null || ! $organisation->isActive()) {
                return ApiResponse::error('Your organisation account is not active.', 403, [], 'organisation_inactive');
            }

            $this->tenant->set($organisation);
        }

        return $next($request);
    }
}
