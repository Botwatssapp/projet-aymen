<?php

use App\Http\Controllers\StorefrontPolicyController;
use App\Support\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes API racine (préfixe api/v1)
|--------------------------------------------------------------------------
| Les routes fonctionnelles vivent dans app/Domains/<Domain>/Routes/*.php et
| sont chargées par App\Providers\DomainServiceProvider.
*/

Route::get('/health', HealthController::class)->name('health');
Route::get('/storefront/policies', StorefrontPolicyController::class)->name('storefront.policies');

Route::get('/', fn () => \App\Support\ApiResponse::success([
    'name' => config('app.name'),
    'api_version' => 'v1',
    'documentation' => rtrim((string) config('app.url'), '/').'/api/v1/health',
], 'API AUROUS opérationnelle.'))->name('api.root');
