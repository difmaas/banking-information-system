<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'nik_masked' => $this->maskedNik(),
            'terms_accepted_at' => $this->terms_accepted_at?->toISOString(),
            'privacy_policy_version' => $this->privacy_policy_version,
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->pluck('name')->all()),
        ];
    }
}
