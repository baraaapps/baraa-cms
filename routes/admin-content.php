<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\ContentTypeController;
use App\Http\Controllers\Admin\TagController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin — Content routes (Worker 1)
|--------------------------------------------------------------------------
| Wiring: this file must be required from routes/web.php (or bootstrap
| routing) — Worker 5 owns that wiring. Until then, tests load it directly.
*/

Route::middleware(['web', 'auth', 'role:admin,editor,author'])->prefix('admin')->name('admin.')->group(function () {
    // المحتوى
    Route::get('/contents', [ContentController::class, 'index'])->name('contents.index');
    Route::get('/contents/create', [ContentController::class, 'create'])->name('contents.create');
    Route::post('/contents', [ContentController::class, 'store'])->name('contents.store');
    Route::get('/contents/{content}/edit', [ContentController::class, 'edit'])->name('contents.edit');
    Route::put('/contents/{content}', [ContentController::class, 'update'])->name('contents.update');
    Route::post('/contents/{content}/publish', [ContentController::class, 'publish'])->name('contents.publish');
    Route::post('/contents/{content}/submit', [ContentController::class, 'submit'])->name('contents.submit');
    Route::post('/contents/{content}/schedule', [ContentController::class, 'schedule'])->name('contents.schedule');
    Route::get('/contents/{content}/revisions', [ContentController::class, 'revisions'])->name('contents.revisions');
    Route::post('/contents/{content}/revisions/{revision}/restore', [ContentController::class, 'restoreRevision'])->name('contents.revisions.restore');

    // أنواع المحتوى
    Route::get('/types', [ContentTypeController::class, 'index'])->name('types.index');
    Route::post('/types', [ContentTypeController::class, 'store'])->name('types.store');

    // التصنيفات والوسوم
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::get('/tags', [TagController::class, 'index'])->name('tags.index');
    Route::post('/tags', [TagController::class, 'store'])->name('tags.store');
});
