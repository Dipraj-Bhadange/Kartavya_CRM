<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBureau;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'bureau_id', 'client_id', 'name', 'relationship', 'phone',
    'email', 'address', 'city', 'notes', 'status', 'verified_by', 'checked_at',
])]
class ClientReference extends Model
{
    use BelongsToBureau;

    protected function casts(): array
    {
        return [
            'checked_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
