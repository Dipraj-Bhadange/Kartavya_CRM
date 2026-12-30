<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBureau;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'bureau_id', 'invited_by', 'name', 'email', 'phone', 'role',
    'designation', 'city', 'token_hash', 'expires_at', 'accepted_at',
])]
#[Hidden(['token_hash'])]
class StaffInvitation extends Model
{
    use BelongsToBureau;

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function isUsable(): bool
    {
        return $this->accepted_at === null && $this->expires_at->isFuture();
    }
}
