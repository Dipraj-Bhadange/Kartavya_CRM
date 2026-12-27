<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            throw ApiException::unauthorized();
        }

        if (! $user->isSuperAdmin()) {
            throw ApiException::forbidden('SaaS Super Admin privileges are required.');
        }

        return $next($request);
    }
}
