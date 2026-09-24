<?php

declare(strict_types=1);

namespace App\Domains\Analytics\Http\Controllers;

use App\Domains\Analytics\Http\Requests\TrackEventRequest;
use App\Domains\Analytics\Services\AnalyticsService;
use App\Domains\Users\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class AnalyticsController
{
    public function __construct(private readonly AnalyticsService $analytics) {}

    public function track(TrackEventRequest $request): JsonResponse
    {
        $user = $request->user('sanctum');

        $event = $this->analytics->track(
            $request->validated(),
            $request,
            $user instanceof User ? $user : null,
        );

        return ApiResponse::created(['id' => $event->uuid], 'Événement enregistré.');
    }
}
