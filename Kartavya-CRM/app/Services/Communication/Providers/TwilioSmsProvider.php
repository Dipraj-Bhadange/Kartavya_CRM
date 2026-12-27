<?php

namespace App\Services\Communication\Providers;

use App\Services\Communication\Contracts\SmsProviderInterface;
use Illuminate\Support\Facades\Http;

class TwilioSmsProvider implements SmsProviderInterface
{
    public function driverName(): string
    {
        return 'twilio';
    }

    public function send(string $recipient, string $body, array $options = []): array
    {
        $sid = (string) config('services.sms.twilio.sid');
        $token = (string) config('services.sms.twilio.token');
        $from = (string) config('services.sms.twilio.from');

        if ($sid === '' || $token === '' || $from === '') {
            return [
                'provider' => $this->driverName(),
                'provider_message_id' => null,
                'status' => 'failed',
                'is_sandbox' => false,
                'raw' => [],
                'error' => 'Twilio SMS credentials are not configured.',
            ];
        }

        $response = Http::withBasicAuth($sid, $token)
            ->asForm()
            ->timeout(15)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                'From' => $from,
                'To' => $recipient,
                'Body' => $body,
            ]);

        if ($response->failed()) {
            return [
                'provider' => $this->driverName(),
                'provider_message_id' => null,
                'status' => 'failed',
                'is_sandbox' => false,
                'raw' => $response->json() ?? ['status' => $response->status()],
                'error' => $response->json('message') ?? 'Twilio API request failed.',
            ];
        }

        return [
            'provider' => $this->driverName(),
            'provider_message_id' => $response->json('sid'),
            'status' => 'sent',
            'is_sandbox' => false,
            'raw' => $response->json() ?? [],
            'error' => null,
        ];
    }

    public function verifyWebhookSignature(string $payload, ?string $signatureHeader): bool
    {
        $secret = (string) (config('services.sms.twilio.token') ?: config('services.sms.webhook_secret'));
        if ($secret === '' || ! $signatureHeader) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $payload, $secret), $signatureHeader);
    }
}
