<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBureau;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'bureau_id', 'name', 'slug', 'channel', 'category',
    'provider_template_id', 'language', 'subject', 'body', 'variables',
    'approval_status', 'is_active', 'created_by',
])]
class MessageTemplate extends Model
{
    use BelongsToBureau, SoftDeletes;

    protected function casts(): array
    {
        return [
            'variables' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Render template replacing {{variable}} tokens safely.
     *
     * @param  array<string, scalar|null>  $data
     */
    public function render(array $data): string
    {
        $output = $this->body;

        foreach ($data as $key => $value) {
            $output = str_replace(
                ['{{'.$key.'}}', '{{ '.$key.' }}'],
                (string) ($value ?? ''),
                $output,
            );
        }

        return $output;
    }
}
