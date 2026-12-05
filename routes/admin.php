<?php

use App\Http\Controllers\Admin\ApiTokenController;
use App\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Route;

$adminMiddleware = ['web', 'auth'];

// Worker 4 registers the `role` middleware alias; use it when available.
if (class_exists(\App\Http\Middleware\RoleMiddleware::class)) {
    $adminMiddleware[] = 'role:admin,editor,author';
}

Route::middleware($adminMiddleware)->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');

    Route::get('/api-tokens', [ApiTokenController::class, 'index'])->name('api-tokens.index');
    Route::post('/api-tokens', [ApiTokenController::class, 'store'])->name('api-tokens.store');
    Route::delete('/api-tokens/{token}', [ApiTokenController::class, 'destroy'])->name('api-tokens.destroy');
});
