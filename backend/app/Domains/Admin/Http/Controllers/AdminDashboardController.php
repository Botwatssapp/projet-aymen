<?php

declare(strict_types=1);

namespace App\Domains\Admin\Http\Controllers;

use App\Domains\Admin\Services\AdminDashboardService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class AdminDashboardController
{
    public function __construct(
        private readonly AdminDashboardService $dashboard,
    ) {}

    public function index(): JsonResponse
    {
        return ApiResponse::success($this->dashboard->build());
    }
}