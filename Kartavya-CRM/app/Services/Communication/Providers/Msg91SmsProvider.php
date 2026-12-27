<?php

namespace App\Services\Communication\Providers;

use App\Services\Communication\Contracts\SmsProviderInterface;
use Illuminate\Support\Facades\Http;

class Msg91SmsProvider implements SmsProviderInterface
{
    public function driverName(): string
    {
        return 'msg91';
    }

    public function send(string $recipient, string $body, array $options = []): array
    {
        $authKey = (string) config('services.sms.msg91.auth_key');
        $senderId = (string) config('services.sms.msg91.sender_id');
        $baseUrl = rtrim((string) config('services.sms.msg91.base_url'), '/');

        if ($authKey === '' || $senderId === '') {
            return [
                'provider' => $this->driverName(),
                'provider_message_id' => null,
                'status' => 'failed',
                'is_sandbox' => false,
                'raw' => [],
                'error' => 'MSG91 SMS credentials are not configured.',
            ];
        }

        $response = Http::withHeaders(['authkey' => $authKey])
            ->timeout(15)
            ->post("{$baseUrl}/flow/", [
                'template_id' => $options['provider_template_id'] ?? '',
                'sender' => $senderId,
                'short_url' => '0',
                'mobiles' => preg_replace('/[^\d]/', '', $recipient),
                'message' => $body,
            ]);

        if ($response->failed()) {
            return [
                'provider' => $this->driverName(),
                'provider_message_id' => null,
                'status' => 'failed',
                'is_sandbox' => false,
                'raw' => $response->json() ?? ['status' => $response->status()],
                'error' => 'MSG91 SMS API request failed.',
            ];
        }

        return [
            'provider' => $this->driverName(),
            'provider_message_id' => $response->json('request_id'),
            'status' => 'sent',
            'is_sandbox' => false,
            'raw' => $response->json() ?? [],
            'error' => null,
        ];
    }

    public function verifyWebhookSignature(string $payload, ?string $signatureHeader): bool
    {
        $secret = (string) config('services.sms.webhook_secret');
        if ($secret === '' || ! $signatureHeader) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $payload, $secret), $signatureHeader);
    }
}
