<?php

use App\Http\Controllers\Admin\MenuController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin menu routes (Worker 2)
|--------------------------------------------------------------------------
| Required by Worker 5 from bootstrap/app.php (see routes/web.php note).
| Auth guard is applied here; add `role:admin,editor` once Worker 4's
| RoleMiddleware lands (middleware alias `role`).
*/

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/menus', [MenuController::class, 'index'])->name('menus.index');
    Route::get('/menus/create', [MenuController::class, 'create'])->name('menus.create');
    Route::post('/menus', [MenuController::class, 'store'])->name('menus.store');
    Route::get('/menus/{menu}/edit', [MenuController::class, 'edit'])->name('menus.edit');
    Route::put('/menus/{menu}', [MenuController::class, 'update'])->name('menus.update');
    Route::delete('/menus/{menu}', [MenuController::class, 'destroy'])->name('menus.destroy');
});
