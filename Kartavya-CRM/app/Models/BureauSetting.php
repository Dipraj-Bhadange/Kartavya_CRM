<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBureau;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['bureau_id', 'group', 'key', 'value', 'type'])]
class BureauSetting extends Model
{
    use BelongsToBureau;

    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }
}
