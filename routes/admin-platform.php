<?php

use App\Http\Controllers\Admin\CommentController as AdminCommentController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\CommentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin platform routes — comments, users, settings (Worker 4)
|--------------------------------------------------------------------------
| All admin routes require an authenticated user; moderation is open to
| editors and admins, while users and settings are admin-only.
*/

Route::middleware(['web', 'auth'])->prefix('admin')->name('admin.')->group(function () {
    Route::middleware('role:admin,editor')->group(function () {
        Route::get('/comments', [AdminCommentController::class, 'index'])->name('comments.index');
        Route::post('/comments/{comment}/approve', [AdminCommentController::class, 'approve'])->name('comments.approve');
        Route::post('/comments/{comment}/reject', [AdminCommentController::class, 'reject'])->name('comments.reject');
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users/{user}/role', [UserController::class, 'updateRole'])->name('users.role');
        Route::get('/settings', [SettingController::class, 'index'])->name('settings');
        Route::post('/settings', [SettingController::class, 'save'])->name('settings.save');
    });
});

/*
|--------------------------------------------------------------------------
| Public comment submission (Worker 4)
|--------------------------------------------------------------------------
| Light rate limit: max 5 submissions per minute per IP.
*/
Route::middleware(['web', 'throttle:5,1'])->post('/comments', [CommentController::class, 'store'])->name('comments.store');
