<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBureau;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'bureau_id', 'membership_id', 'client_id', 'from_plan_id', 'to_plan_id',
    'action', 'amount', 'currency', 'previous_expiry_date', 'new_expiry_date',
    'performed_by', 'notes',
])]
class MembershipTransaction extends Model
{
    use BelongsToBureau;

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'previous_expiry_date' => 'date',
            'new_expiry_date' => 'date',
        ];
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }

    public function fromPlan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class, 'from_plan_id');
    }

    public function toPlan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class, 'to_plan_id');
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
