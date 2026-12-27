<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBureau;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'bureau_id', 'client_id', 'education_level', 'degree', 'specialization',
    'college', 'passing_year', 'additional_qualifications', 'is_highest',
])]
class ClientEducation extends Model
{
    use BelongsToBureau;

    protected $table = 'client_educations';

    protected function casts(): array
    {
        return [
            'passing_year' => 'integer',
            'is_highest' => 'boolean',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
