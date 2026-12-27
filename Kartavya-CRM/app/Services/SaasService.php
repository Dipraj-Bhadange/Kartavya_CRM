<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\SubscriptionStatus;
use App\Exceptions\ApiException;
use App\Models\Bureau;
use App\Models\BureauSubscription;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SaasService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function subscribeBureau(Bureau $bureau, SubscriptionPlan $plan, User $actor, bool $isTrial = false): BureauSubscription
    {
        return DB::transaction(function () use ($bureau, $plan, $actor, $isTrial): BureauSubscription {
            // Close previous active/trialing subscription cleanly.
            BureauSubscription::query()->withoutGlobalScope('bureau')
                ->where('bureau_id', $bureau->id)
                ->whereIn('status', ['active', 'trialing'])
                ->update(['status' => SubscriptionStatus::Cancelled->value, 'cancelled_at' => now()]);

            $durationDays = $isTrial
                ? (int) config('kartavya.subscription.trial_days', 14)
                : (int) $plan->duration_days;

            $status = $isTrial ? SubscriptionStatus::Trialing->value : SubscriptionStatus::Active->value;

            $subscription = BureauSubscription::query()->withoutGlobalScope('bureau')->create([
                'bureau_id' => $bureau->id,
                'subscription_plan_id' => $plan->id,
                'status' => $status,
                'starts_at' => now(),
                'ends_at' => now()->addDays($durationDays),
                'trial_ends_at' => $isTrial ? now()->addDays($durationDays) : null,
                'price_snapshot' => $plan->price,
                'currency' => $plan->currency,
                'limits_snapshot' => $plan->limitsSnapshot(),
            ]);

            if (! $isTrial && (float) $plan->price > 0) {
                $subtotal = (float) $plan->price;
                $taxRate = (float) config('kartavya.payments.default_tax_rate', 18.0);
                $taxAmount = round($subtotal * ($taxRate / 100), 2);
                $total = round($subtotal + $taxAmount, 2);

                SubscriptionInvoice::query()->withoutGlobalScope('bureau')->create([
                    'bureau_id' => $bureau->id,
                    'bureau_subscription_id' => $subscription->id,
                    'invoice_number' => 'SAAS-'.now()->format('Ym').'-'.strtoupper(Str::random(6)),
                    'status' => InvoiceStatus::Issued->value,
                    'currency' => $plan->currency,
                    'subtotal' => $subtotal,
                    'tax_rate' => $taxRate,
                    'tax_amount' => $taxAmount,
                    'total_amount' => $total,
                    'amount_paid' => 0,
                    'issue_date' => today()->toDateString(),
                    'due_date' => today()->addDays(7)->toDateString(),
                    'line_items' => [[
                        'description' => "SaaS Plan: {$plan->name} ({$plan->billing_interval})",
                        'quantity' => 1,
                        'unit_price' => $subtotal,
                        'total' => $subtotal,
                    ]],
                ]);
            }

            $this->auditLogger->log('saas.subscription_updated', $subscription, null, ['plan' => $plan->slug, 'status' => $status], $bureau->id, $actor->id);

            return $subscription->load(['plan', 'invoices']);
        });
    }

    public function recordSubscriptionPayment(SubscriptionInvoice $invoice, array $data, User $actor): SubscriptionPayment
    {
        if ($invoice->status === InvoiceStatus::Paid->value) {
            throw ApiException::unprocessable('Subscription invoice is already paid.');
        }

        return DB::transaction(function () use ($invoice, $data, $actor): SubscriptionPayment {
            $status = $data['status'] ?? 'pending';

            $payment = SubscriptionPayment::query()->withoutGlobalScope('bureau')->create([
                'bureau_id' => $invoice->bureau_id,
                'bureau_subscription_id' => $invoice->bureau_subscription_id,
                'subscription_invoice_id' => $invoice->id,
                'payment_reference' => 'SPAY-'.strtoupper(Str::random(12)),
                'gateway' => $data['gateway'] ?? 'sandbox',
                'gateway_transaction_id' => $data['gateway_transaction_id'] ?? null,
                'payment_method' => $data['payment_method'] ?? 'bank_transfer',
                'amount' => $data['amount'] ?? $invoice->total_amount,
                'currency' => $invoice->currency,
                'status' => $status,
                'is_sandbox' => ($data['gateway'] ?? 'sandbox') === 'sandbox',
                'paid_at' => $status === 'succeeded' ? now() : null,
            ]);

            if ($status === 'succeeded') {
                $totalPaid = (float) SubscriptionPayment::query()->withoutGlobalScope('bureau')
                    ->where('subscription_invoice_id', $invoice->id)
                    ->where('status', 'succeeded')
                    ->sum('amount');

                $invoice->update([
                    'amount_paid' => $totalPaid,
                    'status' => $totalPaid >= (float) $invoice->total_amount ? 'paid' : 'partially_paid',
                    'paid_at' => $totalPaid >= (float) $invoice->total_amount ? now() : null,
                ]);
            }

            $this->auditLogger->log('saas.payment_recorded', $payment, null, ['status' => $status, 'amount' => $payment->amount], $invoice->bureau_id, $actor->id);

            return $payment;
        });
    }
}
