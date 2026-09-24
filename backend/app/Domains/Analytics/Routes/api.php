<?php

use App\Domains\Analytics\Http\Controllers\AnalyticsController;
use Illuminate\Support\Facades\Route;

Route::post('analytics/events', [AnalyticsController::class, 'track'])->name('analytics.track');
