<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBureau;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'bureau_id', 'match_id', 'actor_id', 'action', 'from_status',
    'to_status', 'notes', 'metadata',
])]
class MatchHistory extends Model
{
    use BelongsToBureau;

    protected $table = 'match_history';

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    public function clientMatch(): BelongsTo
    {
        return $this->belongsTo(ClientMatch::class, 'match_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
