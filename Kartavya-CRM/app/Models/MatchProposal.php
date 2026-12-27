<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBureau;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'bureau_id', 'match_id', 'from_client_id', 'to_client_id', 'proposed_by',
    'status', 'message', 'sent_at', 'expires_at', 'responded_at',
])]
class MatchProposal extends Model
{
    use BelongsToBureau, SoftDeletes;

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'expires_at' => 'datetime',
            'responded_at' => 'datetime',
        ];
    }

    public function clientMatch(): BelongsTo
    {
        return $this->belongsTo(ClientMatch::class, 'match_id');
    }

    public function fromClient(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'from_client_id');
    }

    public function toClient(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'to_client_id');
    }

    public function proposer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(MatchResponse::class)->latest('responded_at');
    }

    public function meetings(): HasMany
    {
        return $this->hasMany(MatchMeeting::class);
    }
}
