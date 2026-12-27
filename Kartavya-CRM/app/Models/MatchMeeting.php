<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBureau;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'bureau_id', 'match_id', 'match_proposal_id', 'title', 'scheduled_at',
    'mode', 'location', 'meeting_link', 'status', 'scheduled_by',
    'agenda', 'outcome_notes',
])]
class MatchMeeting extends Model
{
    use BelongsToBureau;

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
        ];
    }

    public function clientMatch(): BelongsTo
    {
        return $this->belongsTo(ClientMatch::class, 'match_id');
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(MatchProposal::class, 'match_proposal_id');
    }

    public function scheduler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scheduled_by');
    }
}
