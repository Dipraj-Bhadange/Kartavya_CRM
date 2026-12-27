<?php

namespace App\Services\Communication\Providers;

use App\Services\Communication\Contracts\WhatsAppProviderInterface;
use Illuminate\Support\Facades\Http;

class MetaWhatsAppCloudProvider implements WhatsAppProviderInterface
{
    public function driverName(): string
    {
        return 'meta_whatsapp_cloud';
    }

    public function sendText(string $recipient, string $body, array $options = []): array
    {
        $phoneNumberId = (string) config('services.whatsapp.phone_number_id');
        $accessToken = (string) config('services.whatsapp.access_token');
        $version = (string) config('services.whatsapp.api_version', 'v21.0');
        $baseUrl = rtrim((string) config('services.whatsapp.base_url', 'https://graph.facebook.com'), '/');

        if ($phoneNumberId === '' || $accessToken === '') {
            return [
                'provider' => $this->driverName(),
                'provider_message_id' => null,
                'status' => 'failed',
                'is_sandbox' => false,
                'raw' => [],
                'error' => 'WhatsApp Business Cloud API credentials are not configured.',
            ];
        }

        $response = Http::withToken($accessToken)
            ->timeout(15)
            ->post("{$baseUrl}/{$version}/{$phoneNumberId}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => preg_replace('/[^\d]/', '', $recipient),
                'type' => 'text',
                'text' => ['body' => $body],
            ]);

        if ($response->failed()) {
            return [
                'provider' => $this->driverName(),
                'provider_message_id' => null,
                'status' => 'failed',
                'is_sandbox' => false,
                'raw' => $response->json() ?? ['status' => $response->status()],
                'error' => $response->json('error.message') ?? 'Meta WhatsApp API request failed.',
            ];
        }

        $messageId = $response->json('messages.0.id');

        return [
            'provider' => $this->driverName(),
            'provider_message_id' => is_string($messageId) ? $messageId : null,
            // Accepted by Cloud API; becomes delivered/read only via webhook status update.
            'status' => 'sent',
            'is_sandbox' => false,
            'raw' => $response->json() ?? [],
            'error' => null,
        ];
    }

    public function sendTemplate(string $recipient, string $templateName, string $language, array $variables = []): array
    {
        $phoneNumberId = (string) config('services.whatsapp.phone_number_id');
        $accessToken = (string) config('services.whatsapp.access_token');
        $version = (string) config('services.whatsapp.api_version', 'v21.0');
        $baseUrl = rtrim((string) config('services.whatsapp.base_url', 'https://graph.facebook.com'), '/');

        if ($phoneNumberId === '' || $accessToken === '') {
            return [
                'provider' => $this->driverName(),
                'provider_message_id' => null,
                'status' => 'failed',
                'is_sandbox' => false,
                'raw' => [],
                'error' => 'WhatsApp Business Cloud API credentials are not configured.',
            ];
        }

        $parameters = array_map(
            fn ($v) => ['type' => 'text', 'text' => (string) $v],
            array_values($variables),
        );

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => preg_replace('/[^\d]/', '', $recipient),
            'type' => 'template',
            'template' => [
                'name' => $templateName,
                'language' => ['code' => $language ?: 'en'],
            ],
        ];

        if ($parameters !== []) {
            $payload['template']['components'] = [
                ['type' => 'body', 'parameters' => $parameters],
            ];
        }

        $response = Http::withToken($accessToken)
            ->timeout(15)
            ->post("{$baseUrl}/{$version}/{$phoneNumberId}/messages", $payload);

        if ($response->failed()) {
            return [
                'provider' => $this->driverName(),
                'provider_message_id' => null,
                'status' => 'failed',
                'is_sandbox' => false,
                'raw' => $response->json() ?? ['status' => $response->status()],
                'error' => $response->json('error.message') ?? 'Meta WhatsApp template request failed.',
            ];
        }

        return [
            'provider' => $this->driverName(),
            'provider_message_id' => $response->json('messages.0.id'),
            'status' => 'sent',
            'is_sandbox' => false,
            'raw' => $response->json() ?? [],
            'error' => null,
        ];
    }

    public function verifyWebhookSignature(string $payload, ?string $signatureHeader): bool
    {
        $secret = (string) config('services.whatsapp.app_secret');
        if ($secret === '' || ! $signatureHeader) {
            return false;
        }

        $expected = 'sha256='.hash_hmac('sha256', $payload, $secret);

        return hash_equals($expected, $signatureHeader);
    }
}
