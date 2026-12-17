<?php

declare(strict_types=1);

namespace App\Domains\Admin\Http\Controllers;

use App\Domains\Admin\Http\Resources\AdminStaffCapabilitiesResource;
use App\Domains\Users\Http\Resources\UserResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Identité staff back-office (administrateur ou gestionnaire autorisé).
 */
class AdminAccessController
{
    public function ping(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->loadMissing('roles.permissions');

        return ApiResponse::success([
            'ok' => true,
            'user_id' => $user->uuid,
            'backoffice' => true,
            // Compat tests / garde front existants
            'admin' => $user->isAdmin(),
            'capabilities' => AdminStaffCapabilitiesResource::make($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->loadMissing(['roles.permissions', 'profile']);

        return ApiResponse::success([
            'user' => UserResource::make($user),
            'capabilities' => AdminStaffCapabilitiesResource::make($user),
        ]);
    }
}