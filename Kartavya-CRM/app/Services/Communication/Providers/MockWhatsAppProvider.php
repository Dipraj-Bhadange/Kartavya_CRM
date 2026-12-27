<?php

namespace App\Services\Communication\Providers;

use App\Services\Communication\Contracts\WhatsAppProviderInterface;
use Illuminate\Support\Str;

class MockWhatsAppProvider implements WhatsAppProviderInterface
{
    public function driverName(): string
    {
        return 'whatsapp_mock';
    }

    public function sendText(string $recipient, string $body, array $options = []): array
    {
        return [
            'provider' => $this->driverName(),
            'provider_message_id' => 'wamid.sandbox.'.Str::uuid()->toString(),
            // Never claim handset delivery in sandbox mode until webhook confirmation arrives.
            'status' => 'accepted_sandbox',
            'is_sandbox' => true,
            'raw' => [
                'sandbox' => true,
                'note' => 'Accepted by sandbox mock provider. Awaiting webhook confirmation for delivered status.',
                'recipient' => $recipient,
            ],
            'error' => null,
        ];
    }

    public function sendTemplate(string $recipient, string $templateName, string $language, array $variables = []): array
    {
        return [
            'provider' => $this->driverName(),
            'provider_message_id' => 'wamid.sandbox.'.Str::uuid()->toString(),
            'status' => 'accepted_sandbox',
            'is_sandbox' => true,
            'raw' => [
                'sandbox' => true,
                'template' => $templateName,
                'language' => $language,
                'recipient' => $recipient,
            ],
            'error' => null,
        ];
    }

    public function verifyWebhookSignature(string $payload, ?string $signatureHeader): bool
    {
        $secret = (string) (config('services.whatsapp.app_secret') ?: config('services.sms.webhook_secret'));
        if ($secret === '' || ! $signatureHeader) {
            return false;
        }

        $expected = 'sha256='.hash_hmac('sha256', $payload, $secret);

        return hash_equals($expected, $signatureHeader);
    }
}
