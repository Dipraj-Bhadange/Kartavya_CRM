<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

final class ApiResponse
{
    public static function success(
        mixed $data = null,
        string $message = 'Success',
        int $status = 200,
    ): JsonResponse {
        if ($data instanceof JsonResource) {
            return $data->additional(['message' => $message])
                ->response()
                ->setStatusCode($status);
        }

        return response()->json([
            'data' => $data ?? (object) [],
            'message' => $message,
        ], $status);
    }

    public static function created(
        mixed $data = null,
        string $message = 'Resource created successfully.',
    ): JsonResponse {
        return self::success($data, $message, 201);
    }

    public static function paginated(
        ResourceCollection $collection,
        string $message = 'Success',
    ): JsonResponse {
        return $collection->additional(['message' => $message])
            ->response()
            ->setStatusCode(200);
    }

    /**
     * @param  array<string, mixed>  $errors
     */
    public static function error(
        string $message,
        int $status = 400,
        array $errors = [],
        ?string $code = null,
    ): JsonResponse {
        $payload = [
            'message' => $message,
            'errors' => $errors === [] ? (object) [] : $errors,
        ];

        if ($code !== null) {
            $payload['code'] = $code;
        }

        return response()->json($payload, $status);
    }
}
