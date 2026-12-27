<?php

namespace App\Services\Payments\Drivers;

use App\Models\Payment;
use App\Services\Payments\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Facades\Http;

class StripePaymentGateway implements PaymentGatewayInterface
{
    public function name(): string
    {
        return 'stripe';
    }

    public function createOrder(Payment $payment, array $options = []): array
    {
        $secretKey = (string) config('services.stripe.secret_key');
        $baseUrl = rtrim((string) config('services.stripe.base_url', 'https://api.stripe.com/v1'), '/');

        if ($secretKey === '') {
            return [
                'gateway_transaction_id' => null,
                'status' => 'failed',
                'is_sandbox' => false,
                'checkout_payload' => [],
                'error' => 'Stripe API credentials are not configured.',
            ];
        }

        $response = Http::withToken($secretKey)
            ->asForm()
            ->timeout(15)
            ->post("{$baseUrl}/payment_intents", [
                'amount' => (int) round(((float) $payment->amount) * 100),
                'currency' => strtolower($payment->currency),
                'metadata[payment_reference]' => $payment->payment_reference,
            ]);

        if ($response->failed()) {
            return [
                'gateway_transaction_id' => null,
                'status' => 'failed',
                'is_sandbox' => false,
                'checkout_payload' => $response->json() ?? [],
                'error' => $response->json('error.message') ?? 'Stripe payment intent failed.',
            ];
        }

        return [
            'gateway_transaction_id' => $response->json('id'),
            'status' => 'pending',
            'is_sandbox' => str_starts_with($secretKey, 'sk_test_'),
            'checkout_payload' => [
                'payment_intent_id' => $response->json('id'),
                'client_secret' => $response->json('client_secret'),
            ],
            'error' => null,
        ];
    }

    public function refund(Payment $originalPayment, float $amount, ?string $reason = null): array
    {
        $secretKey = (string) config('services.stripe.secret_key');
        $baseUrl = rtrim((string) config('services.stripe.base_url', 'https://api.stripe.com/v1'), '/');

        if ($secretKey === '' || ! $originalPayment->gateway_transaction_id) {
            return [
                'gateway_refund_id' => null,
                'status' => 'failed',
                'raw' => [],
                'error' => 'Stripe credentials or PaymentIntent ID missing.',
            ];
        }

        $response = Http::withToken($secretKey)
            ->asForm()
            ->timeout(15)
            ->post("{$baseUrl}/refunds", [
                'payment_intent' => $originalPayment->gateway_transaction_id,
                'amount' => (int) round($amount * 100),
            ]);

        if ($response->failed()) {
            return [
                'gateway_refund_id' => null,
                'status' => 'failed',
                'raw' => $response->json() ?? [],
                'error' => $response->json('error.message') ?? 'Stripe refund failed.',
            ];
        }

        return [
            'gateway_refund_id' => $response->json('id'),
            'status' => 'succeeded',
            'raw' => $response->json() ?? [],
            'error' => null,
        ];
    }

    public function verifyWebhookSignature(string $payload, ?string $signatureHeader): bool
    {
        $secret = (string) config('services.stripe.webhook_secret');
        if ($secret === '' || ! $signatureHeader) {
            return false;
        }

        $parts = [];
        foreach (explode(',', $signatureHeader) as $segment) {
            $kv = explode('=', trim($segment), 2);
            if (count($kv) === 2) {
                $parts[$kv[0]] = $kv[1];
            }
        }

        if (! isset($parts['t'], $parts['v1'])) {
            return false;
        }

        $signedPayload = $parts['t'].'.'.$payload;
        $expected = hash_hmac('sha256', $signedPayload, $secret);

        return hash_equals($expected, $parts['v1']);
    }
}
