<?php

namespace App\Services\Communication\Contracts;

interface WhatsAppProviderInterface
{
    public function driverName(): string;

    /**
     * @param  array<string, mixed>  $options
     * @return array{provider: string, provider_message_id: string|null, status: string, is_sandbox: bool, raw: array<string, mixed>, error: string|null}
     */
    public function sendText(string $recipient, string $body, array $options = []): array;

    /**
     * @param  array<int|string, mixed>  $variables
     * @return array{provider: string, provider_message_id: string|null, status: string, is_sandbox: bool, raw: array<string, mixed>, error: string|null}
     */
    public function sendTemplate(string $recipient, string $templateName, string $language, array $variables = []): array;

    public function verifyWebhookSignature(string $payload, ?string $signatureHeader): bool;
}
