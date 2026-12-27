<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBureau;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['bureau_id', 'name', 'code', 'type', 'gateway', 'is_active', 'config'])]
#[Hidden(['config'])]
class PaymentMethod extends Model
{
    use BelongsToBureau;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'config' => 'array',
        ];
    }
}
