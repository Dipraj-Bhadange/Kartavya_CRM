<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBureau;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['bureau_id', 'client_id', 'shortlisted_client_id', 'match_id', 'added_by', 'notes'])]
class ShortlistedProfile extends Model
{
    use BelongsToBureau;

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function shortlistedClient(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'shortlisted_client_id');
    }

    public function clientMatch(): BelongsTo
    {
        return $this->belongsTo(ClientMatch::class, 'match_id');
    }

    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }
}
