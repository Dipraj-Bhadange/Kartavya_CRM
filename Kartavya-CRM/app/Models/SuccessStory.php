<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBureau;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'bureau_id', 'couple_names', 'bride_client_id', 'groom_client_id',
    'city', 'wedding_date', 'match_duration_days', 'quote',
    'handled_by_staff_id', 'published',
])]
class SuccessStory extends Model
{
    use BelongsToBureau, SoftDeletes;

    protected function casts(): array
    {
        return [
            'wedding_date' => 'date',
            'match_duration_days' => 'integer',
            'published' => 'boolean',
        ];
    }

    public function bride(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'bride_client_id');
    }

    public function groom(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'groom_client_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by_staff_id');
    }
}
