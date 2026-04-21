<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

// Public — login endpoint
Route::post('/login', [AuthController::class, 'login'])->name('api.login');

Route::middleware(['auth:sanctum', 'admin'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');

    // Products
    Route::get('/products',              [ProductController::class, 'index'])->name('api.products.index');
    Route::post('/products',             [ProductController::class, 'store'])->name('api.products.store');
    Route::get('/products/{product}',    [ProductController::class, 'show'])->name('api.products.show');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('api.products.destroy');
    Route::delete('/products',           [ProductController::class, 'bulkDelete'])->name('api.products.bulk-delete');
});
