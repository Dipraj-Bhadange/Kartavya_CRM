<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use App\Services\SubscriptionLimitService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleEnabled
{
    public function __construct(private readonly SubscriptionLimitService $limits) {}

    public function handle(Request $request, Closure $next, string $module): Response
    {
        $user = $request->user();

        if (! $user) {
            throw ApiException::unauthorized();
        }

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        if ($user->bureau_id) {
            $this->limits->assertModuleEnabled($user->bureau_id, $module);
        }

        return $next($request);
    }
}
