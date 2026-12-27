<?php

namespace App\Services\Payments\Contracts;

use App\Models\Payment;

interface PaymentGatewayInterface
{
    public function name(): string;

    /**
     * Initiate a payment intent/order with the gateway. NEVER marks a failed/pending payment as succeeded!
     *
     * @param  array<string, mixed>  $options
     * @return array{gateway_transaction_id: string|null, status: string, is_sandbox: bool, checkout_payload: array<string, mixed>, error: string|null}
     */
    public function createOrder(Payment $payment, array $options = []): array;

    /**
     * Refund a previously succeeded payment.
     *
     * @return array{gateway_refund_id: string|null, status: string, raw: array<string, mixed>, error: string|null}
     */
    public function refund(Payment $originalPayment, float $amount, ?string $reason = null): array;

    public function verifyWebhookSignature(string $payload, ?string $signatureHeader): bool;
}
