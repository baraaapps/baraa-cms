<?php

use App\Http\Controllers\Api\ContentApiController;
use App\Http\Controllers\Api\MediaApiController;
use App\Http\Controllers\Api\TaxonomyApiController;
use App\Http\Controllers\ApiDocsController;
use App\Http\Middleware\ApiTokenAuth;
use Illuminate\Support\Facades\Route;

// API documentation page (HTML, public).
Route::middleware('web')->group(function () {
    Route::get('/api-docs', ApiDocsController::class)->name('api.docs');
});

Route::middleware(['api', ApiTokenAuth::class])->prefix('api/v1')->name('api.')->group(function () {
    Route::get('/posts', [ContentApiController::class, 'index'])->defaults('type', 'post')->name('posts.index');
    Route::get('/posts/{slug}', [ContentApiController::class, 'show'])->defaults('type', 'post')->name('posts.show');

    Route::get('/pages', [ContentApiController::class, 'index'])->defaults('type', 'page')->name('pages.index');
    Route::get('/pages/{slug}', [ContentApiController::class, 'show'])->defaults('type', 'page')->name('pages.show');

    Route::get('/contents', [ContentApiController::class, 'index'])->name('contents.index');
    Route::get('/contents/{slug}', [ContentApiController::class, 'show'])->name('contents.show');

    Route::get('/media', [MediaApiController::class, 'index'])->name('media.index');

    Route::get('/categories', [TaxonomyApiController::class, 'categories'])->name('categories.index');
    Route::get('/tags', [TaxonomyApiController::class, 'tags'])->name('tags.index');
});
