<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\ApiException;
use App\Models\Bureau;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Membership;
use App\Models\Payment;
use App\Models\PaymentGatewayLog;
use App\Models\User;
use App\Notifications\InvoiceGeneratedNotification;
use App\Notifications\PaymentSucceededNotification;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BillingService
{
    public function __construct(
        private readonly PaymentGatewayManager $gatewayManager,
        private readonly AuditLogger $auditLogger,
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createInvoice(array $data, User $actor): Invoice
    {
        $bureauId = (int) $actor->bureau_id;
        $client = Client::query()->where('bureau_id', $bureauId)->find((int) $data['client_id']);
        if (! $client) {
            throw ApiException::unprocessable('Client does not belong to this bureau.', ['client_id' => ['Invalid client.']]);
        }

        if (! empty($data['membership_id'])) {
            $membership = Membership::query()->where('bureau_id', $bureauId)->where('client_id', $client->id)->find((int) $data['membership_id']);
            if (! $membership) {
                throw ApiException::unprocessable('Membership does not belong to this client/bureau.');
            }
        }

        return DB::transaction(function () use ($data, $actor, $bureauId, $client): Invoice {
            $lineItems = [];
            $subtotal = 0.0;

            foreach ($data['line_items'] as $item) {
                $qty = max(1, (int) ($item['quantity'] ?? 1));
                $unitPrice = round((float) $item['unit_price'], 2);
                $total = round($qty * $unitPrice, 2);
                $subtotal += $total;

                $lineItems[] = [
                    'description' => (string) $item['description'],
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'total' => $total,
                ];
            }

            $discount = round(min($subtotal, max(0.0, (float) ($data['discount_amount'] ?? 0))), 2);
            $bureau = Bureau::query()->find($bureauId);
            $taxRate = round(max(0.0, (float) ($data['tax_rate'] ?? $bureau?->getSetting('tax_rate', config('kartavya.payments.default_tax_rate', 18.0)))), 2);
            $taxable = round($subtotal - $discount, 2);
            $taxAmount = round($taxable * ($taxRate / 100), 2);
            $totalAmount = round($taxable + $taxAmount, 2);

            $invoice = Invoice::query()->create([
                'bureau_id' => $bureauId,
                'client_id' => $client->id,
                'membership_id' => $data['membership_id'] ?? null,
                'invoice_number' => $this->generateInvoiceNumber($bureauId),
                'status' => InvoiceStatus::Issued->value,
                'currency' => $data['currency'] ?? $bureau?->currency ?? 'INR',
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'amount_paid' => 0,
                'amount_refunded' => 0,
                'balance_due' => $totalAmount,
                'issue_date' => $data['issue_date'] ?? today()->toDateString(),
                'due_date' => $data['due_date'] ?? today()->addDays(7)->toDateString(),
                'line_items' => $lineItems,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            $this->auditLogger->log('invoice.created', $invoice, null, ['invoice_number' => $invoice->invoice_number, 'total' => $totalAmount], $bureauId, $actor->id);
            $this->activityLogger->log($bureauId, 'invoice.created', "Invoice {$invoice->invoice_number} generated for {$client->full_name}.", $invoice, $client->id, null, $actor->id);

            $actor->notify(new InvoiceGeneratedNotification($invoice));

            return $invoice->load(['client:id,client_code,full_name,mobile,email', 'payments']);
        });
    }

    /**
     * Record a client payment (offline confirmed OR gateway order kept strictly pending until verified webhook).
     *
     * @param  array<string, mixed>  $data
     * @return array{payment: Payment, checkout: array<string, mixed>}
     */
    public function recordPayment(array $data, User $actor): array
    {
        $bureauId = (int) $actor->bureau_id;
        $client = Client::query()->where('bureau_id', $bureauId)->find((int) $data['client_id']);
        if (! $client) {
            throw ApiException::unprocessable('Client does not belong to this bureau.', ['client_id' => ['Invalid client.']]);
        }

        $invoice = null;
        if (! empty($data['invoice_id'])) {
            $invoice = Invoice::query()->where('bureau_id', $bureauId)->where('client_id', $client->id)->find((int) $data['invoice_id']);
            if (! $invoice) {
                throw ApiException::unprocessable('Invoice does not belong to this client/bureau.', ['invoice_id' => ['Invalid invoice.']]);
            }
        }

        $amount = round((float) $data['amount'], 2);
        if ($amount <= 0) {
            throw ApiException::unprocessable('Payment amount must be greater than zero.', ['amount' => ['Amount must be > 0.']]);
        }

        $gateway = strtolower((string) ($data['gateway'] ?? 'offline'));
        $isOffline = $gateway === 'offline';

        // Never trust a frontend-supplied status for online gateways.
        $requestedStatus = $isOffline ? ($data['status'] ?? PaymentStatus::Succeeded->value) : PaymentStatus::Pending->value;
        if ($isOffline && ! in_array($requestedStatus, [PaymentStatus::Succeeded->value, PaymentStatus::Pending->value, PaymentStatus::Failed->value], true)) {
            $requestedStatus = PaymentStatus::Pending->value;
        }

        return DB::transaction(function () use ($data, $actor, $bureauId, $client, $invoice, $amount, $gateway, $isOffline, $requestedStatus): array {
            $payment = Payment::query()->create([
                'bureau_id' => $bureauId,
                'invoice_id' => $invoice?->id,
                'client_id' => $client->id,
                'membership_id' => $data['membership_id'] ?? $invoice?->membership_id,
                'payment_method_id' => $data['payment_method_id'] ?? null,
                'payment_reference' => 'PAY-'.strtoupper(Str::random(12)),
                'receipt_number' => $requestedStatus === PaymentStatus::Succeeded->value ? $this->generateReceiptNumber($bureauId) : null,
                'payment_type' => 'payment',
                'gateway' => $gateway,
                'gateway_transaction_id' => $data['gateway_transaction_id'] ?? null,
                'method_label' => $data['method_label'] ?? ($isOffline ? 'cash' : $gateway),
                'amount' => $amount,
                'currency' => $data['currency'] ?? $invoice?->currency ?? 'INR',
                'status' => $requestedStatus,
                'is_sandbox' => $isOffline ? false : (bool) config('kartavya.payments.sandbox_mode', true),
                'paid_at' => $requestedStatus === PaymentStatus::Succeeded->value ? now() : null,
                'failure_reason' => $requestedStatus === PaymentStatus::Failed->value ? ($data['failure_reason'] ?? 'Marked failed') : null,
                'notes' => $data['notes'] ?? null,
                'recorded_by' => $actor->id,
            ]);

            $checkout = [];

            if (! $isOffline) {
                $driver = $this->gatewayManager->driver($gateway);
                $order = $driver->createOrder($payment, $data);

                $payment->update([
                    'gateway_transaction_id' => $order['gateway_transaction_id'],
                    'status' => $order['status'],
                    'is_sandbox' => $order['is_sandbox'],
                    'failure_reason' => $order['error'],
                ]);

                PaymentGatewayLog::query()->create([
                    'bureau_id' => $bureauId,
                    'payment_id' => $payment->id,
                    'gateway' => $gateway,
                    'event' => 'create_order',
                    'gateway_transaction_id' => $order['gateway_transaction_id'],
                    'status' => $order['status'],
                    'signature_verified' => false,
                    'payload' => ['payment_reference' => $payment->payment_reference, 'amount' => $amount],
                    'response' => $order['checkout_payload'],
                ]);

                $checkout = $order['checkout_payload'];
            }

            if ($invoice && $payment->status === PaymentStatus::Succeeded->value) {
                $this->recalculateInvoice($invoice);
                $actor->notify(new PaymentSucceededNotification($payment));
            }

            $this->auditLogger->log('payment.recorded', $payment, null, ['status' => $payment->status, 'amount' => $amount, 'gateway' => $gateway], $bureauId, $actor->id);

            return [
                'payment' => $payment->fresh(['invoice', 'client:id,client_code,full_name']),
                'checkout' => $checkout,
            ];
        });
    }

    public function refundPayment(Payment $originalPayment, float $amount, ?string $reason, User $actor): Payment
    {
        if ($originalPayment->payment_type === 'refund') {
            throw ApiException::unprocessable('Cannot refund a refund record.');
        }

        if (! in_array($originalPayment->status, [PaymentStatus::Succeeded->value, PaymentStatus::PartiallyRefunded->value], true)) {
            throw ApiException::unprocessable('Only succeeded payments can be refunded.');
        }

        $refundable = round((float) $originalPayment->amount - (float) $originalPayment->refunded_amount, 2);
        $amount = round($amount, 2);

        if ($amount <= 0 || $amount > $refundable) {
            throw ApiException::unprocessable("Refund amount must be between 0.01 and {$refundable}.", [
                'amount' => ["Maximum refundable balance is {$refundable}."],
            ]);
        }

        return DB::transaction(function () use ($originalPayment, $amount, $reason, $actor): Payment {
            $gatewayRefundId = null;
            $status = PaymentStatus::Succeeded->value;

            if ($originalPayment->gateway !== 'offline') {
                $driver = $this->gatewayManager->driver($originalPayment->gateway);
                $res = $driver->refund($originalPayment, $amount, $reason);
                $gatewayRefundId = $res['gateway_refund_id'];
                if ($res['status'] !== 'succeeded') {
                    throw ApiException::unprocessable('Gateway refund failed: '.($res['error'] ?? 'unknown error'));
                }
            }

            $refund = Payment::query()->create([
                'bureau_id' => $originalPayment->bureau_id,
                'invoice_id' => $originalPayment->invoice_id,
                'client_id' => $originalPayment->client_id,
                'membership_id' => $originalPayment->membership_id,
                'payment_reference' => 'REF-'.strtoupper(Str::random(12)),
                'payment_type' => 'refund',
                'refund_of_payment_id' => $originalPayment->id,
                'gateway' => $originalPayment->gateway,
                'gateway_transaction_id' => $gatewayRefundId,
                'method_label' => $originalPayment->method_label,
                'amount' => $amount,
                'currency' => $originalPayment->currency,
                'status' => $status,
                'is_sandbox' => $originalPayment->is_sandbox,
                'paid_at' => now(),
                'notes' => $reason,
                'recorded_by' => $actor->id,
            ]);

            $newRefundedTotal = round((float) $originalPayment->refunded_amount + $amount, 2);
            $originalPayment->update([
                'refunded_amount' => $newRefundedTotal,
                'status' => $newRefundedTotal >= (float) $originalPayment->amount
                    ? PaymentStatus::Refunded->value
                    : PaymentStatus::PartiallyRefunded->value,
            ]);

            if ($originalPayment->invoice) {
                $this->recalculateInvoice($originalPayment->invoice);
            }

            $this->auditLogger->log('payment.refunded', $refund, null, ['original_payment_id' => $originalPayment->id, 'amount' => $amount, 'reason' => $reason], $originalPayment->bureau_id, $actor->id);

            return $refund;
        });
    }

    public function confirmWebhookPayment(string $gateway, string $gatewayTransactionId, string $eventStatus, array $payload): ?Payment
    {
        return DB::transaction(function () use ($gateway, $gatewayTransactionId, $eventStatus, $payload): ?Payment {
            $payment = Payment::query()->withoutGlobalScope('bureau')
                ->where('gateway', $gateway)
                ->where('gateway_transaction_id', $gatewayTransactionId)
                ->first();

            PaymentGatewayLog::query()->create([
                'bureau_id' => $payment?->bureau_id,
                'payment_id' => $payment?->id,
                'gateway' => $gateway,
                'event' => 'webhook_'.$eventStatus,
                'gateway_transaction_id' => $gatewayTransactionId,
                'status' => $eventStatus,
                'signature_verified' => true,
                'payload' => $payload,
            ]);

            if (! $payment) {
                return null;
            }

            $newStatus = match (strtolower($eventStatus)) {
                'succeeded', 'captured', 'paid' => PaymentStatus::Succeeded->value,
                'failed' => PaymentStatus::Failed->value,
                default => $payment->status,
            };

            $update = ['status' => $newStatus];
            if ($newStatus === PaymentStatus::Succeeded->value && ! $payment->paid_at) {
                $update['paid_at'] = now();
                $update['receipt_number'] = $payment->receipt_number ?: $this->generateReceiptNumber($payment->bureau_id);
            } elseif ($newStatus === PaymentStatus::Failed->value) {
                $update['failure_reason'] = $payload['failure_reason'] ?? 'Gateway reported payment failure.';
            }

            $payment->update($update);

            if ($payment->invoice_id && $newStatus === PaymentStatus::Succeeded->value) {
                $invoice = Invoice::query()->withoutGlobalScope('bureau')->find($payment->invoice_id);
                if ($invoice) {
                    $this->recalculateInvoice($invoice);
                }
            }

            return $payment;
        });
    }

    public function recalculateInvoice(Invoice $invoice): Invoice
    {
        $paid = (float) Payment::query()->withoutGlobalScope('bureau')
            ->where('invoice_id', $invoice->id)
            ->where('payment_type', 'payment')
            ->whereIn('status', [PaymentStatus::Succeeded->value, PaymentStatus::PartiallyRefunded->value, PaymentStatus::Refunded->value])
            ->sum('amount');

        $refunded = (float) Payment::query()->withoutGlobalScope('bureau')
            ->where('invoice_id', $invoice->id)
            ->where('payment_type', 'refund')
            ->where('status', PaymentStatus::Succeeded->value)
            ->sum('amount');

        $netPaid = max(0.0, round($paid - $refunded, 2));
        $total = (float) $invoice->total_amount;
        $balanceDue = max(0.0, round($total - $netPaid, 2));

        $status = match (true) {
            $refunded > 0 && $netPaid <= 0 => InvoiceStatus::Refunded->value,
            $balanceDue <= 0 && $total > 0 => InvoiceStatus::Paid->value,
            $netPaid > 0 && $balanceDue > 0 => InvoiceStatus::PartiallyPaid->value,
            $invoice->due_date && $invoice->due_date->isPast() => InvoiceStatus::Overdue->value,
            default => InvoiceStatus::Issued->value,
        };

        $invoice->update([
            'amount_paid' => round($paid, 2),
            'amount_refunded' => round($refunded, 2),
            'balance_due' => $balanceDue,
            'status' => $status,
            'paid_at' => $status === InvoiceStatus::Paid->value ? ($invoice->paid_at ?? now()) : $invoice->paid_at,
        ]);

        return $invoice->fresh();
    }

    private function generateInvoiceNumber(int $bureauId): string
    {
        $bureau = Bureau::query()->find($bureauId);
        $prefix = $bureau?->getSetting('invoice_prefix', 'INV-'.$bureau->code) ?: 'INV';
        $count = Invoice::withTrashed()->withoutGlobalScope('bureau')->where('bureau_id', $bureauId)->count() + 1;

        do {
            $number = sprintf('%s-%s-%04d', $prefix, now()->format('Ym'), $count++);
        } while (Invoice::withTrashed()->withoutGlobalScope('bureau')->where('bureau_id', $bureauId)->where('invoice_number', $number)->exists());

        return $number;
    }

    private function generateReceiptNumber(int $bureauId): string
    {
        $bureau = Bureau::query()->find($bureauId);
        $prefix = $bureau?->getSetting('receipt_prefix', 'RCP-'.$bureau->code) ?: 'RCP';

        return sprintf('%s-%s-%s', $prefix, now()->format('Ymd'), strtoupper(Str::random(5)));
    }
}
