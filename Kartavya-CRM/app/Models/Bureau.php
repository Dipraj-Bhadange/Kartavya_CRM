<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'name', 'slug', 'code', 'email', 'phone', 'alternate_phone', 'website',
    'address', 'city', 'district', 'state', 'country', 'pincode',
    'gst_number', 'registration_number', 'logo_path', 'timezone', 'currency',
    'status', 'owner_id', 'metadata', 'trial_ends_at', 'suspended_at',
])]
class Bureau extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'trial_ends_at' => 'datetime',
            'suspended_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function settings(): HasMany
    {
        return $this->hasMany(BureauSetting::class);
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(BureauSubscription::class);
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(BureauSubscription::class)
            ->whereIn('status', ['active', 'trialing'])
            ->where('ends_at', '>=', now())
            ->latestOfMany('ends_at');
    }

    public function matchCriteria(): HasMany
    {
        return $this->hasMany(MatchCriterion::class);
    }

    public function getSetting(string $key, mixed $default = null): mixed
    {
        $setting = $this->settings()->where('key', $key)->first();

        return $setting ? $setting->value : $default;
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && $this->suspended_at === null;
    }
}
