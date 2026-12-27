<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBureau;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'bureau_id', 'client_id', 'min_age', 'max_age', 'min_height_cm', 'max_height_cm',
    'preferred_marital_statuses', 'preferred_religions', 'preferred_castes',
    'preferred_sub_castes', 'preferred_educations', 'preferred_occupations',
    'min_annual_income', 'max_annual_income', 'preferred_states', 'preferred_districts',
    'preferred_manglik_statuses', 'preferred_rashis', 'preferred_diet', 'notes',
])]
class ClientPartnerPreference extends Model
{
    use BelongsToBureau;

    protected function casts(): array
    {
        return [
            'min_age' => 'integer',
            'max_age' => 'integer',
            'min_height_cm' => 'integer',
            'max_height_cm' => 'integer',
            'preferred_marital_statuses' => 'array',
            'preferred_religions' => 'array',
            'preferred_castes' => 'array',
            'preferred_sub_castes' => 'array',
            'preferred_educations' => 'array',
            'preferred_occupations' => 'array',
            'min_annual_income' => 'decimal:2',
            'max_annual_income' => 'decimal:2',
            'preferred_states' => 'array',
            'preferred_districts' => 'array',
            'preferred_manglik_statuses' => 'array',
            'preferred_rashis' => 'array',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
