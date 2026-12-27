<?php

namespace App\Http\Resources;

use App\Services\FileStorageService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $files = app(FileStorageService::class);

        return [
            'id' => $this->id,
            'bureau_id' => $this->bureau_id,
            'client_code' => $this->client_code,
            'status' => $this->status,
            'is_verified' => (bool) $this->is_verified,
            'source' => $this->source,
            'personal' => [
                'full_name' => $this->full_name,
                'gender' => $this->gender,
                'date_of_birth' => $this->date_of_birth?->format('Y-m-d'),
                'age' => $this->computedAge(),
                'height_cm' => $this->height_cm,
                'weight_kg' => $this->weight_kg !== null ? (float) $this->weight_kg : null,
                'marital_status' => $this->marital_status,
                'religion' => $this->religion,
                'caste' => $this->caste,
                'sub_caste' => $this->sub_caste,
                'gotra' => $this->gotra,
                'manglik_status' => $this->manglik_status,
                'rashi' => $this->rashi,
                'nakshatra' => $this->nakshatra,
                'birth_time' => $this->birth_time,
                'birth_place' => $this->birth_place,
                'mother_tongue' => $this->mother_tongue,
                'complexion' => $this->complexion,
                'diet' => $this->diet,
                'about' => $this->about,
                'has_profile_photo' => $this->profile_photo_path !== null,
            ],
            'contact' => [
                'mobile' => $this->mobile,
                'alternate_mobile' => $this->alternate_mobile,
                'email' => $this->email,
                'address' => $this->address,
                'state' => $this->state,
                'district' => $this->district,
                'taluka' => $this->taluka,
                'village' => $this->village,
                'pincode' => $this->pincode,
            ],
            'assigned_staff' => $this->whenLoaded('assignedStaff', fn () => $this->assignedStaff ? [
                'id' => $this->assignedStaff->id,
                'name' => $this->assignedStaff->name,
                'email' => $this->assignedStaff->email,
                'designation' => $this->assignedStaff->designation,
            ] : null),
            'highest_education' => $this->whenLoaded('highestEducation'),
            'current_occupation' => $this->whenLoaded('currentOccupation'),
            'educations' => $this->whenLoaded('educations'),
            'occupations' => $this->whenLoaded('occupations'),
            'family' => $this->whenLoaded('family'),
            'references' => $this->whenLoaded('references'),
            'partner_preference' => $this->whenLoaded('partnerPreference'),
            'notes' => $this->whenLoaded('notes'),
            'status_histories' => $this->whenLoaded('statusHistories'),
            'active_membership' => $this->whenLoaded('activeMembership'),
            'photos' => $this->whenLoaded('photos', fn () => $this->photos->map(fn ($photo) => [
                'id' => $photo->id,
                'category' => $photo->category,
                'original_name' => $photo->original_name,
                'mime_type' => $photo->mime_type,
                'size_bytes' => $photo->size_bytes,
                'is_primary' => (bool) $photo->is_primary,
                'signed_url' => $files->signedDownloadUrl('api.v1.files.photo', ['photo' => $photo->id]),
                'created_at' => $photo->created_at?->toIso8601String(),
            ])),
            'documents' => $this->whenLoaded('documents', fn () => $this->documents->map(fn ($doc) => [
                'id' => $doc->id,
                'document_type' => $doc->document_type,
                'title' => $doc->title,
                'original_name' => $doc->original_name,
                'mime_type' => $doc->mime_type,
                'size_bytes' => $doc->size_bytes,
                'is_verified' => (bool) $doc->is_verified,
                'signed_url' => $files->signedDownloadUrl('api.v1.files.document', ['document' => $doc->id]),
                'created_at' => $doc->created_at?->toIso8601String(),
            ])),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
