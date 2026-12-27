<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBureau;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'bureau_id', 'message_id', 'client_id', 'channel', 'provider', 'event',
    'status', 'provider_message_id', 'recipient', 'is_sandbox',
    'request_payload', 'response_payload', 'error_message', 'logged_at',
])]
class CommunicationLog extends Model
{
    use BelongsToBureau;

    protected function casts(): array
    {
        return [
            'is_sandbox' => 'boolean',
            'request_payload' => 'array',
            'response_payload' => 'array',
            'logged_at' => 'datetime',
        ];
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }
}
