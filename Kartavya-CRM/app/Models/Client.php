<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBureau;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'bureau_id', 'client_code', 'assigned_staff_id', 'created_by',
    'full_name', 'gender', 'date_of_birth', 'age', 'height_cm', 'weight_kg',
    'marital_status', 'profile_photo_path', 'religion', 'caste', 'sub_caste',
    'gotra', 'manglik_status', 'rashi', 'nakshatra', 'birth_time', 'birth_place',
    'mother_tongue', 'complexion', 'diet', 'about',
    'mobile', 'alternate_mobile', 'email', 'address', 'state', 'district',
    'taluka', 'village', 'pincode', 'status', 'is_verified', 'source',
])]
class Client extends Model
{
    use BelongsToBureau, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'age' => 'integer',
            'height_cm' => 'integer',
            'weight_kg' => 'decimal:2',
            'is_verified' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Client $client): void {
            if ($client->date_of_birth !== null) {
                $client->age = Carbon::parse($client->date_of_birth)->age;
            }
        });
    }

    public function assignedStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_staff_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ClientPhoto::class)->orderByDesc('is_primary')->orderBy('sort_order');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ClientDocument::class)->latest();
    }

    public function educations(): HasMany
    {
        return $this->hasMany(ClientEducation::class)->orderByDesc('is_highest')->orderByDesc('passing_year');
    }

    public function highestEducation(): HasOne
    {
        return $this->hasOne(ClientEducation::class)->where('is_highest', true);
    }

    public function occupations(): HasMany
    {
        return $this->hasMany(ClientOccupation::class)->orderByDesc('is_current')->latest();
    }

    public function currentOccupation(): HasOne
    {
        return $this->hasOne(ClientOccupation::class)->where('is_current', true)->latestOfMany();
    }

    public function family(): HasOne
    {
        return $this->hasOne(ClientFamily::class);
    }

    public function references(): HasMany
    {
        return $this->hasMany(ClientReference::class);
    }

    public function partnerPreference(): HasOne
    {
        return $this->hasOne(ClientPartnerPreference::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(ClientNote::class)->orderByDesc('is_pinned')->latest();
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(ClientStatusHistory::class)->latest();
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class)->latest('expiry_date');
    }

    public function activeMembership(): HasOne
    {
        return $this->hasOne(Membership::class)
            ->where('status', 'active')
            ->whereDate('expiry_date', '>=', today())
            ->latestOfMany('expiry_date');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->latest();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest();
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class)->latest('scheduled_at');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class)->latest();
    }

    public function matches(): HasMany
    {
        return $this->hasMany(ClientMatch::class, 'primary_client_id');
    }

    public function shortlistedProfiles(): HasMany
    {
        return $this->hasMany(ShortlistedProfile::class, 'client_id');
    }

    public function staffAssignments(): HasMany
    {
        return $this->hasMany(StaffAssignment::class)->latest('assigned_at');
    }

    public function computedAge(): ?int
    {
        return $this->date_of_birth?->age ?? $this->age;
    }
}
