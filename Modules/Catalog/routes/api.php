<?php

use Illuminate\Support\Facades\Route;
use Modules\Catalog\Http\Controllers\ServiceController;

Route::prefix('v1')->group(function () {
    Route::get('services', [ServiceController::class, 'index'])->name('services.index');
    Route::get('services/{service}', [ServiceController::class, 'show'])->name('services.show');

    Route::middleware(['auth:sanctum'])->group(function () {
        Route::post('services', [ServiceController::class, 'store'])->name('services.store');
        Route::put('services/{service}', [ServiceController::class, 'update'])->name('services.update');
        Route::delete('services/{service}', [ServiceController::class, 'destroy'])->name('services.destroy');
        Route::post('services/purchase', [ServiceController::class, 'purchase'])->name('services.purchase');
    });
});
