<?php

use App\Domains\Users\Http\Controllers\AddressController;
use App\Domains\Users\Http\Controllers\ProfileController;
use App\Domains\Users\Models\City;
use App\Domains\Users\Models\Country;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('account')->name('account.')->middleware('auth:sanctum')->group(function (): void {
    Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('addresses/default', [AddressController::class, 'defaultAddress'])->name('addresses.default');
    Route::patch('addresses/{uuid}/default', [AddressController::class, 'makeDefault'])->name('addresses.make-default');
    Route::apiResource('addresses', AddressController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['addresses' => 'uuid']);
});

// Référentiel géographique public (formulaires de livraison).
Route::get('countries', fn () => ApiResponse::success(
    Country::active()->orderBy('name')->get(['iso2', 'iso3', 'name', 'phone_code', 'currency_code', 'is_shippable'])
))->name('countries.index');

Route::get('countries/{iso2}/cities', fn (Request $request, string $iso2) => ApiResponse::success(
    City::active()
        ->whereHas('country', fn ($q) => $q->where('iso2', strtoupper($iso2)))
        ->orderBy('name')
        ->get(['name', 'slug', 'region', 'postal_code'])
))->name('countries.cities');
