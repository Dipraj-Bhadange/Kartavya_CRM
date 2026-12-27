<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBureau;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'bureau_id', 'subscription_plan_id', 'status', 'starts_at', 'ends_at',
    'trial_ends_at', 'cancelled_at', 'cancellation_reason', 'auto_renew',
    'price_snapshot', 'currency', 'limits_snapshot', 'metadata',
])]
class BureauSubscription extends Model
{
    use BelongsToBureau;

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'auto_renew' => 'boolean',
            'price_snapshot' => 'decimal:2',
            'limits_snapshot' => 'array',
            'metadata' => 'array',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(SubscriptionInvoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    public function isCurrentlyActive(): bool
    {
        return in_array($this->status, ['active', 'trialing'], true)
            && $this->ends_at !== null
            && $this->ends_at->isFuture();
    }
}
