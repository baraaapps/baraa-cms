<?php

use App\Http\Controllers\Admin\MediaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin media routes (Worker 3)
|--------------------------------------------------------------------------
| Wired into the application by Worker 5 (bootstrap/app.php).
| Names per spec: admin.media.index / admin.media.store / admin.media.destroy
| (admin.media.update is an extra route for editing alt text.)
*/

Route::middleware(['web', 'auth'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/media', [MediaController::class, 'index'])->name('media.index');
    Route::post('/media', [MediaController::class, 'store'])->name('media.store');
    Route::put('/media/{media}', [MediaController::class, 'update'])->name('media.update');
    Route::delete('/media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');
});
