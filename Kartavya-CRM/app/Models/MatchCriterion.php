<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBureau;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['bureau_id', 'criterion_key', 'label', 'weight', 'is_enabled', 'is_mandatory', 'config'])]
class MatchCriterion extends Model
{
    use BelongsToBureau;

    protected $table = 'match_criteria';

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
            'is_enabled' => 'boolean',
            'is_mandatory' => 'boolean',
            'config' => 'array',
        ];
    }
}
