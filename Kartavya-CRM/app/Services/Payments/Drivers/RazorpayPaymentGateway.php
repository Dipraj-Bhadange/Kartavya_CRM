<?php

namespace App\Services\Payments\Drivers;

use App\Models\Payment;
use App\Services\Payments\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Facades\Http;

class RazorpayPaymentGateway implements PaymentGatewayInterface
{
    public function name(): string
    {
        return 'razorpay';
    }

    public function createOrder(Payment $payment, array $options = []): array
    {
        $keyId = (string) config('services.razorpay.key_id');
        $keySecret = (string) config('services.razorpay.key_secret');
        $baseUrl = rtrim((string) config('services.razorpay.base_url', 'https://api.razorpay.com/v1'), '/');

        if ($keyId === '' || $keySecret === '') {
            return [
                'gateway_transaction_id' => null,
                'status' => 'failed',
                'is_sandbox' => false,
                'checkout_payload' => [],
                'error' => 'Razorpay API credentials are not configured.',
            ];
        }

        $response = Http::withBasicAuth($keyId, $keySecret)
            ->timeout(15)
            ->post("{$baseUrl}/orders", [
                'amount' => (int) round(((float) $payment->amount) * 100),
                'currency' => $payment->currency,
                'receipt' => $payment->payment_reference,
            ]);

        if ($response->failed()) {
            return [
                'gateway_transaction_id' => null,
                'status' => 'failed',
                'is_sandbox' => false,
                'checkout_payload' => $response->json() ?? [],
                'error' => $response->json('error.description') ?? 'Razorpay order creation failed.',
            ];
        }

        return [
            'gateway_transaction_id' => $response->json('id'),
            'status' => 'pending',
            'is_sandbox' => str_starts_with($keyId, 'rzp_test_'),
            'checkout_payload' => [
                'order_id' => $response->json('id'),
                'amount' => $response->json('amount'),
                'currency' => $response->json('currency'),
                'key_id' => $keyId,
            ],
            'error' => null,
        ];
    }

    public function refund(Payment $originalPayment, float $amount, ?string $reason = null): array
    {
        $keyId = (string) config('services.razorpay.key_id');
        $keySecret = (string) config('services.razorpay.key_secret');
        $baseUrl = rtrim((string) config('services.razorpay.base_url', 'https://api.razorpay.com/v1'), '/');

        if ($keyId === '' || $keySecret === '' || ! $originalPayment->gateway_transaction_id) {
            return [
                'gateway_refund_id' => null,
                'status' => 'failed',
                'raw' => [],
                'error' => 'Razorpay credentials or transaction ID missing.',
            ];
        }

        $response = Http::withBasicAuth($keyId, $keySecret)
            ->timeout(15)
            ->post("{$baseUrl}/payments/{$originalPayment->gateway_transaction_id}/refund", [
                'amount' => (int) round($amount * 100),
                'notes' => array_filter(['reason' => $reason]),
            ]);

        if ($response->failed()) {
            return [
                'gateway_refund_id' => null,
                'status' => 'failed',
                'raw' => $response->json() ?? [],
                'error' => $response->json('error.description') ?? 'Razorpay refund failed.',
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
        $secret = (string) config('services.razorpay.webhook_secret');
        if ($secret === '' || ! $signatureHeader) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $payload, $secret), $signatureHeader);
    }
}
