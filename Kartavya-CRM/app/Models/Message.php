<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBureau;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'bureau_id', 'conversation_id', 'client_id', 'sender_id',
    'message_template_id', 'channel', 'direction', 'recipient', 'subject',
    'body', 'template_variables', 'attachments', 'provider',
    'provider_message_id', 'status', 'is_sandbox', 'attempts', 'error_message',
    'sent_at', 'delivered_at', 'read_at', 'failed_at',
])]
class Message extends Model
{
    use BelongsToBureau;

    protected function casts(): array
    {
        return [
            'template_variables' => 'array',
            'attachments' => 'array',
            'is_sandbox' => 'boolean',
            'attempts' => 'integer',
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'read_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(MessageTemplate::class, 'message_template_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(CommunicationLog::class)->latest('logged_at');
    }
}
