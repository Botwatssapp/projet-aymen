<?php

declare(strict_types=1);

namespace App\Domains\Users\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Domains\Users\Models\User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->uuid,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'locale' => $this->locale,
            'is_active' => $this->is_active,
            'email_verified' => $this->email_verified_at !== null,
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->pluck('slug')->all()),
            'permissions' => $this->when(
                $this->relationLoaded('roles'),
                fn () => $this->permissions()->pluck('slug')->all()
            ),
            'profile' => $this->whenLoaded('profile', fn () => [
                'birth_date' => $this->profile?->birth_date?->toDateString(),
                'gender' => $this->profile?->gender,
                'skin_type' => $this->profile?->skin_type,
                'newsletter_opt_in' => (bool) $this->profile?->newsletter_opt_in,
            ]),
            'addresses' => AddressResource::collection($this->whenLoaded('addresses')),
        ];
    }
}
