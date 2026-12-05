<?php

use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public theme routes (Worker 2)
|--------------------------------------------------------------------------
|
| NOTE for Worker 5: bootstrap/app.php should require the other route
| files here (or in bootstrap), e.g.:
|   require __DIR__.'/auth.php';        // login / register / logout
|   require __DIR__.'/admin.php';       // admin dashboard + platform routes
|   require __DIR__.'/admin-content.php';
|   require __DIR__.'/admin-media.php';
|   require __DIR__.'/admin-platform.php';
|   require __DIR__.'/admin-menus.php'; // admin menu CRUD (Worker 2)
|   require __DIR__.'/api.php';         // /api/v1/*
|
*/

Route::get('/', [PublicController::class, 'home'])->name('theme.home');
Route::get('/blog', [PublicController::class, 'blog'])->name('theme.blog');
Route::get('/blog/{slug}', [PublicController::class, 'post'])->name('theme.post');
Route::get('/category/{slug}', [PublicController::class, 'category'])->name('theme.category');
Route::get('/tag/{slug}', [PublicController::class, 'tag'])->name('theme.tag');
Route::get('/services/{slug}', [PublicController::class, 'service'])->name('theme.service');

// Single page — MUST stay last, and must not swallow reserved prefixes
// (/admin, /api, /login, /register, /api-docs, /blog, /category, /tag, /services).
Route::get('/{slug}', [PublicController::class, 'page'])
    ->where('slug', '^(?!admin|api|login|register|api-docs|blog|category|tag|services)[^/]+$')
    ->name('theme.page');
