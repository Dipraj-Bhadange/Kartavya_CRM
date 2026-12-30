<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'bureau_id' => $this->bureau_id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'designation' => $this->designation,
            'timezone' => $this->timezone,
            'is_active' => (bool) $this->is_active,
            'is_super_admin' => (bool) $this->is_super_admin,
            'email_verified' => $this->email_verified_at !== null,
            'email_verified_at' => $this->email_verified_at?->toIso8601String(),
            'phone_verified' => $this->phone_verified_at !== null,
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->map(fn ($r) => [
                'id' => $r->id,
                'name' => $r->name,
                'display_name' => $r->display_name,
            ])),
            'permissions' => $this->when(
                $this->relationLoaded('roles') || $this->is_super_admin,
                fn () => $this->getAllPermissionNames()->values(),
            ),
            'bureau' => new BureauResource($this->whenLoaded('bureau')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
