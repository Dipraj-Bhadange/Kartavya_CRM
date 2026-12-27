<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MatchProposalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'bureau_id' => $this->bureau_id,
            'match_id' => $this->match_id,
            'from_client_id' => $this->from_client_id,
            'to_client_id' => $this->to_client_id,
            'status' => $this->status,
            'message' => $this->message,
            'sent_at' => $this->sent_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'responded_at' => $this->responded_at?->toIso8601String(),
            'from_client' => $this->whenLoaded('fromClient'),
            'to_client' => $this->whenLoaded('toClient'),
            'client_match' => new ClientMatchResource($this->whenLoaded('clientMatch')),
            'responses' => $this->whenLoaded('responses'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
