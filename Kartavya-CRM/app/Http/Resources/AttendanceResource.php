<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $tz = $request->attributes->get('bureau')?->timezone ?: config('kartavya.default_timezone', 'Asia/Kolkata');

        return [
            'id' => $this->id,
            'bureau_id' => $this->bureau_id,
            'user_id' => $this->user_id,
            'attendance_date' => $this->attendance_date?->format('Y-m-d'),
            'timezone' => $tz,
            'check_in_at_utc' => $this->check_in_at?->toIso8601String(),
            'check_in_at_local' => $this->check_in_at?->copy()->setTimezone($tz)->toIso8601String(),
            'check_out_at_utc' => $this->check_out_at?->toIso8601String(),
            'check_out_at_local' => $this->check_out_at?->copy()->setTimezone($tz)->toIso8601String(),
            'working_minutes' => (int) $this->working_minutes,
            'working_hours' => round(((int) $this->working_minutes) / 60, 2),
            'late_minutes' => (int) $this->late_minutes,
            'early_departure_minutes' => (int) $this->early_departure_minutes,
            'status' => $this->status,
            'notes' => $this->notes,
            'user' => $this->whenLoaded('user'),
            'modifier' => $this->whenLoaded('modifier'),
        ];
    }
}
