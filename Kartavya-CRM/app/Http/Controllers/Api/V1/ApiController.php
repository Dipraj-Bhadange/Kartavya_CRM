<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\ResourceCollection;

abstract class ApiController extends Controller
{
    use AuthorizesRequests;

    protected function ok(mixed $data = null, string $message = 'Success', int $status = 200): JsonResponse
    {
        return ApiResponse::success($data, $message, $status);
    }

    protected function created(mixed $data = null, string $message = 'Resource created successfully.'): JsonResponse
    {
        return ApiResponse::created($data, $message);
    }

    protected function paginated(ResourceCollection $collection, string $message = 'Success'): JsonResponse
    {
        return ApiResponse::paginated($collection, $message);
    }

    protected function fail(string $message, int $status = 400, array $errors = [], ?string $code = null): JsonResponse
    {
        return ApiResponse::error($message, $status, $errors, $code);
    }
}
