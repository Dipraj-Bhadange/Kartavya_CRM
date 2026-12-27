<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use App\Models\Bureau;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            throw ApiException::unauthorized();
        }

        if (! $user->is_active) {
            throw ApiException::forbidden('Your account has been deactivated. Contact your administrator.');
        }

        // Super Admin: platform-wide unless explicitly scoping to a bureau via X-Bureau-Id
        if ($user->isSuperAdmin()) {
            $requestedBureauId = $request->header('X-Bureau-Id');

            if ($requestedBureauId !== null && $requestedBureauId !== '') {
                $bureau = Bureau::query()->find((int) $requestedBureauId);

                if (! $bureau) {
                    throw ApiException::notFound('Requested bureau not found.');
                }

                $this->tenantContext->setBureauId($bureau->id, true);
                $request->attributes->set('bureau', $bureau);
            } else {
                $this->tenantContext->bypass(fn () => null);
                // Keep bypassed for the rest of the request lifecycle on super admin routes.
                $this->tenantContext->clear();
                $request->attributes->set('is_platform_scope', true);
            }

            try {
                return $next($request);
            } finally {
                $this->tenantContext->clear();
            }
        }

        // Regular bureau user: NEVER trust client-supplied bureau ID.
        if (! $user->bureau_id) {
            throw ApiException::forbidden('Your user account is not assigned to any matrimony bureau.');
        }

        $requestedHeader = $request->header('X-Bureau-Id');
        if ($requestedHeader !== null && $requestedHeader !== '' && (int) $requestedHeader !== (int) $user->bureau_id) {
            throw ApiException::forbidden('Cross-tenant access denied.');
        }

        $bureau = Bureau::query()->find($user->bureau_id);

        if (! $bureau) {
            throw ApiException::forbidden('Assigned bureau does not exist.');
        }

        if (! $bureau->isActive()) {
            throw ApiException::forbidden('Your bureau account is currently suspended or inactive.');
        }

        $this->tenantContext->setBureauId($bureau->id, true);
        $request->attributes->set('bureau', $bureau);

        try {
            return $next($request);
        } finally {
            $this->tenantContext->clear();
        }
    }
}
