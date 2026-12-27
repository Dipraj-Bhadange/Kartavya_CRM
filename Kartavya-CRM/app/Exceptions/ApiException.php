<?php

namespace App\Exceptions;

use RuntimeException;

class ApiException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $errors
     */
    public function __construct(
        string $message,
        public readonly int $statusCode = 400,
        public readonly array $errors = [],
        public readonly ?string $errorCode = null,
    ) {
        parent::__construct($message, $statusCode);
    }

    public static function notFound(string $message = 'Resource not found.'): self
    {
        return new self($message, 404, [], 'NOT_FOUND');
    }

    public static function forbidden(string $message = 'You do not have permission to perform this action.'): self
    {
        return new self($message, 403, [], 'FORBIDDEN');
    }

    public static function conflict(string $message, array $errors = []): self
    {
        return new self($message, 409, $errors, 'CONFLICT');
    }

    public static function unprocessable(string $message, array $errors = [], ?string $code = null): self
    {
        return new self($message, 422, $errors, $code ?? 'UNPROCESSABLE_ENTITY');
    }

    public static function limitExceeded(string $message, array $details = []): self
    {
        return new self($message, 403, $details, 'SUBSCRIPTION_LIMIT_EXCEEDED');
    }

    public static function unauthorized(string $message = 'Unauthenticated.'): self
    {
        return new self($message, 401, [], 'UNAUTHENTICATED');
    }
}
