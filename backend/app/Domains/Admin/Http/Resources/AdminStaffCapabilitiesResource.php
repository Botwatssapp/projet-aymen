<?php

declare(strict_types=1);

namespace App\Domains\Admin\Http\Resources;

use App\Domains\Users\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class AdminStaffCapabilitiesResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $this->resource;

        return [
            'backoffice' => true,
            'is_administrator' => $user->isAdmin(),
            'is_manager' => $user->isManager(),
            'permissions' => $user->permissions()->pluck('slug')->values()->all(),
        ];
    }
}