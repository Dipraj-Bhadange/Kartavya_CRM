<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBureau;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'bureau_id', 'primary_client_id', 'candidate_client_id', 'match_type',
    'compatibility_score', 'matched_criteria', 'unmatched_criteria',
    'explanation', 'status', 'created_by', 'evaluated_at',
])]
class ClientMatch extends Model
{
    use BelongsToBureau, SoftDeletes;

    protected $table = 'matches';

    protected function casts(): array
    {
        return [
            'compatibility_score' => 'decimal:2',
            'matched_criteria' => 'array',
            'unmatched_criteria' => 'array',
            'evaluated_at' => 'datetime',
        ];
    }

    public function primaryClient(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'primary_client_id');
    }

    public function candidateClient(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'candidate_client_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(MatchProposal::class, 'match_id');
    }

    public function meetings(): HasMany
    {
        return $this->hasMany(MatchMeeting::class, 'match_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(MatchHistory::class, 'match_id')->latest();
    }
}
