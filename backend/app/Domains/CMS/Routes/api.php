<?php

use App\Domains\CMS\Http\Controllers\ContactController;
use App\Domains\CMS\Http\Controllers\MenuController;
use App\Domains\CMS\Http\Controllers\PageController;
use App\Domains\CMS\Http\Controllers\PostController;
use Illuminate\Support\Facades\Route;

Route::post('contact', [ContactController::class, 'store'])
    ->middleware('throttle:contact')
    ->name('contact.store');

Route::post('newsletter', [ContactController::class, 'newsletter'])
    ->middleware('throttle:contact')
    ->name('newsletter.store');

Route::name('cms.')->group(function (): void {
    Route::get('posts', [PostController::class, 'index'])->name('posts.index');
    Route::get('posts/{slug}', [PostController::class, 'show'])->name('posts.show');
    Route::get('pages/{slug}', [PageController::class, 'show'])->name('pages.show');
    Route::get('menus/{slug}', [MenuController::class, 'show'])->name('menus.show');
});
