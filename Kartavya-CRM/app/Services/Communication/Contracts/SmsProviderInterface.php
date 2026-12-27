<?php

namespace App\Services\Communication\Contracts;

interface SmsProviderInterface
{
    public function driverName(): string;

    /**
     * @param  array<string, mixed>  $options
     * @return array{provider: string, provider_message_id: string|null, status: string, is_sandbox: bool, raw: array<string, mixed>, error: string|null}
     */
    public function send(string $recipient, string $body, array $options = []): array;

    public function verifyWebhookSignature(string $payload, ?string $signatureHeader): bool;
}
