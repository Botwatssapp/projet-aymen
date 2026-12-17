<?php

declare(strict_types=1);

namespace App\Domains\Auth\Http\Controllers;

use App\Domains\Auth\Http\Requests\LoginRequest;
use App\Domains\Auth\Http\Requests\RegisterRequest;
use App\Domains\Auth\Services\AuthService;
use App\Domains\Users\Http\Resources\UserResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController
{
    public function __construct(private readonly AuthService $auth) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->auth->register($request->validated(), $request->header('X-Cart-Token'));

        return ApiResponse::created([
            'user' => new UserResource($result['user']),
            'token' => $result['token'],
            'token_type' => 'Bearer',
        ], 'Compte créé avec succès.');
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->auth->login($request->validated(), $request->header('X-Cart-Token'));

        return ApiResponse::success([
            'user' => new UserResource($result['user']),
            'token' => $result['token'],
            'token_type' => 'Bearer',
        ], 'Connexion réussie.');
    }

    public function logout(Request $request): JsonResponse
    {
        $this->auth->logout(
            $request->user(),
            $request->boolean('all_devices'),
            $request->bearerToken(),
        );

        return ApiResponse::message('Déconnexion effectuée.');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load(['roles.permissions', 'profile', 'addresses']);

        return ApiResponse::success(new UserResource($user));
    }
}
