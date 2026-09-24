<?php

use App\Domains\Promotions\Http\Controllers\CouponController;
use App\Domains\Promotions\Http\Controllers\PromotionController;
use Illuminate\Support\Facades\Route;

Route::get('promotions', [PromotionController::class, 'index'])->name('promotions.index');
Route::post('coupons/validate', [CouponController::class, 'validateCode'])->name('coupons.validate');
