<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBureau;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'bureau_id', 'client_id', 'father_name', 'father_occupation',
    'mother_name', 'mother_occupation', 'brothers_count', 'brothers_married',
    'sisters_count', 'sisters_married', 'family_type', 'family_status',
    'family_occupation', 'native_place', 'family_details',
])]
class ClientFamily extends Model
{
    use BelongsToBureau;

    protected function casts(): array
    {
        return [
            'brothers_count' => 'integer',
            'brothers_married' => 'integer',
            'sisters_count' => 'integer',
            'sisters_married' => 'integer',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
