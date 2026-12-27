<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBureau;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'bureau_id', 'bureau_subscription_id', 'subscription_invoice_id',
    'payment_reference', 'gateway', 'gateway_transaction_id', 'payment_method',
    'amount', 'currency', 'status', 'is_sandbox', 'paid_at', 'failure_reason',
    'gateway_payload',
])]
#[Hidden(['gateway_payload'])]
class SubscriptionPayment extends Model
{
    use BelongsToBureau;

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'is_sandbox' => 'boolean',
            'paid_at' => 'datetime',
            'gateway_payload' => 'array',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(BureauSubscription::class, 'bureau_subscription_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(SubscriptionInvoice::class, 'subscription_invoice_id');
    }
}
