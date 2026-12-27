<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClientMatchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'bureau_id' => $this->bureau_id,
            'match_type' => $this->match_type,
            'compatibility_percentage' => (float) $this->compatibility_score,
            'matched_criteria' => $this->matched_criteria ?? [],
            'unmatched_criteria' => $this->unmatched_criteria ?? [],
            'explanation' => $this->explanation,
            'status' => $this->status,
            'evaluated_at' => $this->evaluated_at?->toIso8601String(),
            'primary_client' => new ClientResource($this->whenLoaded('primaryClient')),
            'candidate_client' => new ClientResource($this->whenLoaded('candidateClient')),
            'proposals' => MatchProposalResource::collection($this->whenLoaded('proposals')),
            'meetings' => $this->whenLoaded('meetings'),
            'histories' => $this->whenLoaded('histories'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
