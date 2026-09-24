<?php

use App\Domains\CMS\Http\Controllers\MenuController;
use App\Domains\CMS\Http\Controllers\PageController;
use App\Domains\CMS\Http\Controllers\PostController;
use Illuminate\Support\Facades\Route;

Route::name('cms.')->group(function (): void {
    Route::get('posts', [PostController::class, 'index'])->name('posts.index');
    Route::get('posts/{slug}', [PostController::class, 'show'])->name('posts.show');
    Route::get('pages/{slug}', [PageController::class, 'show'])->name('pages.show');
    Route::get('menus/{slug}', [MenuController::class, 'show'])->name('menus.show');
});
