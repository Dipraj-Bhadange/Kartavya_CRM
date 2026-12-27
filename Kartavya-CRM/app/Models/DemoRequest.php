<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'bureau_name', 'contact_name', 'email', 'phone', 'city', 'state',
    'estimated_clients', 'message', 'status', 'assigned_to', 'scheduled_at',
    'admin_notes',
])]
class DemoRequest extends Model
{
    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
        ];
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
