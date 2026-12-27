<?php

namespace App\Services\Payments\Drivers;

use App\Models\Payment;
use App\Services\Payments\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Str;

class SandboxPaymentGateway implements PaymentGatewayInterface
{
    public function name(): string
    {
        return 'sandbox';
    }

    public function createOrder(Payment $payment, array $options = []): array
    {
        // Always remain pending until verified webhook/confirmation arrives — never fake instant success.
        return [
            'gateway_transaction_id' => 'sbx_txn_'.Str::random(20),
            'status' => 'pending',
            'is_sandbox' => true,
            'checkout_payload' => [
                'sandbox' => true,
                'reference' => $payment->payment_reference,
                'amount' => (float) $payment->amount,
                'currency' => $payment->currency,
                'instructions' => 'Confirm via signed sandbox webhook POST /api/v1/webhooks/payments/sandbox',
            ],
            'error' => null,
        ];
    }

    public function refund(Payment $originalPayment, float $amount, ?string $reason = null): array
    {
        return [
            'gateway_refund_id' => 'sbx_ref_'.Str::random(20),
            'status' => 'succeeded',
            'raw' => [
                'sandbox' => true,
                'original_txn' => $originalPayment->gateway_transaction_id,
                'amount' => $amount,
                'reason' => $reason,
            ],
            'error' => null,
        ];
    }

    public function verifyWebhookSignature(string $payload, ?string $signatureHeader): bool
    {
        $secret = (string) config('services.sandbox_payments.webhook_secret');
        if ($secret === '' || ! $signatureHeader) {
            return false;
        }

        $expected = hash_hmac('sha256', $payload, $secret);

        return hash_equals($expected, $signatureHeader) || hash_equals('sha256='.$expected, $signatureHeader);
    }
}
