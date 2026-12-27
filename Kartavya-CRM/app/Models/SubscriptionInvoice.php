<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBureau;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'bureau_id', 'bureau_subscription_id', 'invoice_number', 'status',
    'currency', 'subtotal', 'discount_amount', 'tax_rate', 'tax_amount',
    'total_amount', 'amount_paid', 'issue_date', 'due_date', 'paid_at',
    'line_items', 'notes',
])]
class SubscriptionInvoice extends Model
{
    use BelongsToBureau;

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'issue_date' => 'date',
            'due_date' => 'date',
            'paid_at' => 'datetime',
            'line_items' => 'array',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(BureauSubscription::class, 'bureau_subscription_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }
}
