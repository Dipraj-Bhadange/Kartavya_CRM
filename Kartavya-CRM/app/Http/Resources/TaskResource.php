<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'bureau_id' => $this->bureau_id,
            'client_id' => $this->client_id,
            'match_id' => $this->match_id,
            'assigned_to' => $this->assigned_to,
            'created_by' => $this->created_by,
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->category,
            'priority' => $this->priority,
            'status' => $this->status,
            'is_overdue' => $this->due_at !== null
                && $this->due_at->isPast()
                && ! in_array($this->status, ['completed', 'cancelled'], true),
            'due_at' => $this->due_at?->toIso8601String(),
            'reminder_at' => $this->reminder_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'client' => $this->whenLoaded('client'),
            'assignee' => $this->whenLoaded('assignee'),
            'creator' => $this->whenLoaded('creator'),
            'comments' => $this->whenLoaded('comments'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
