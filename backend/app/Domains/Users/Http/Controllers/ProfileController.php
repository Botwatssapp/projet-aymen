<?php

declare(strict_types=1);

namespace App\Domains\Users\Http\Controllers;

use App\Domains\Users\Http\Requests\UpdateProfileRequest;
use App\Domains\Users\Http\Resources\UserResource;
use App\Domains\Users\Models\UserProfile;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ProfileController
{
    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $user->fill(array_filter(
            [
                'first_name' => $data['first_name'] ?? null,
                'last_name' => $data['last_name'] ?? null,
                'phone' => $data['phone'] ?? null,
                'locale' => $data['locale'] ?? null,
            ],
            fn ($value) => $value !== null,
        ))->save();

        UserProfile::updateOrCreate(
            ['user_id' => $user->getKey()],
            array_filter([
                'birth_date' => $data['birth_date'] ?? null,
                'gender' => $data['gender'] ?? null,
                'skin_type' => $data['skin_type'] ?? null,
                'hair_type' => $data['hair_type'] ?? null,
                'newsletter_opt_in' => $data['newsletter_opt_in'] ?? null,
                'marketing_opt_in' => $data['marketing_opt_in'] ?? null,
            ], fn ($value) => $value !== null),
        );

        return ApiResponse::success(
            new UserResource($user->fresh(['roles', 'profile', 'addresses'])),
            'Profil mis à jour.',
        );
    }
}
