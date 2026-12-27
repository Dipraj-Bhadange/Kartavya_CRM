<?php

namespace App\Services\Communication\Providers;

use App\Services\Communication\Contracts\SmsProviderInterface;
use Illuminate\Support\Str;

class MockSmsProvider implements SmsProviderInterface
{
    public function driverName(): string
    {
        return 'sms_mock';
    }

    public function send(string $recipient, string $body, array $options = []): array
    {
        return [
            'provider' => $this->driverName(),
            'provider_message_id' => 'sms.sandbox.'.Str::uuid()->toString(),
            'status' => 'accepted_sandbox',
            'is_sandbox' => true,
            'raw' => [
                'sandbox' => true,
                'note' => 'Accepted by sandbox SMS mock provider. Delivery requires provider webhook confirmation.',
                'recipient' => $recipient,
            ],
            'error' => null,
        ];
    }

    public function verifyWebhookSignature(string $payload, ?string $signatureHeader): bool
    {
        $secret = (string) config('services.sms.webhook_secret');
        if ($secret === '' || ! $signatureHeader) {
            return false;
        }

        $expected = hash_hmac('sha256', $payload, $secret);

        return hash_equals($expected, $signatureHeader) || hash_equals('sha256='.$expected, $signatureHeader);
    }
}
