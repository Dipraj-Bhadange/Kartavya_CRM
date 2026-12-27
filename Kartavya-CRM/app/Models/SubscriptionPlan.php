<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'name', 'slug', 'description', 'billing_interval', 'duration_days',
    'price', 'currency', 'max_clients', 'max_staff', 'storage_limit_mb',
    'monthly_sms_limit', 'monthly_whatsapp_limit', 'monthly_email_limit',
    'enabled_modules', 'features', 'is_active', 'is_featured', 'sort_order',
])]
class SubscriptionPlan extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'enabled_modules' => 'array',
            'features' => 'array',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(BureauSubscription::class);
    }

    public function limitsSnapshot(): array
    {
        return [
            'max_clients' => $this->max_clients,
            'max_staff' => $this->max_staff,
            'storage_limit_mb' => $this->storage_limit_mb,
            'monthly_sms_limit' => $this->monthly_sms_limit,
            'monthly_whatsapp_limit' => $this->monthly_whatsapp_limit,
            'monthly_email_limit' => $this->monthly_email_limit,
            'enabled_modules' => $this->enabled_modules ?? [],
        ];
    }
}
