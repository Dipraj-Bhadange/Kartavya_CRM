<?php

namespace App\Services;

use App\Models\Activity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    /**
     * @param  array<string, mixed>|null  $properties
     */
    public function log(
        int $bureauId,
        string $event,
        string $description,
        ?Model $subject = null,
        ?int $clientId = null,
        ?array $properties = null,
        ?int $userId = null,
    ): Activity {
        return Activity::query()->withoutGlobalScope('bureau')->create([
            'bureau_id' => $bureauId,
            'user_id' => $userId ?? Auth::id(),
            'client_id' => $clientId,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'event' => $event,
            'description' => $description,
            'properties' => $properties,
        ]);
    }
}
