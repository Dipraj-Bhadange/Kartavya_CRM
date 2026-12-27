<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBureau;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'bureau_id', 'client_id', 'occupation', 'occupation_category', 'company',
    'designation', 'job_location', 'annual_income', 'income_currency',
    'employment_type', 'is_current',
])]
class ClientOccupation extends Model
{
    use BelongsToBureau;

    protected function casts(): array
    {
        return [
            'annual_income' => 'decimal:2',
            'is_current' => 'boolean',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
