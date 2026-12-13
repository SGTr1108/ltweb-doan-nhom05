<?php

use App\Http\Controllers\Catalog\ProductDetailController;
use App\Http\Controllers\Review\ReviewController;
use Illuminate\Support\Facades\Route;

Route::get('/san-pham/{slug}', [ProductDetailController::class, 'show'])->name('products.show');

Route::prefix('api/v1')->group(function () {
    Route::get('/san-pham/{sanPham}/danh-gia', [ReviewController::class, 'index'])->middleware('throttle:api-read');

    Route::middleware(['auth', 'active', 'customer', 'throttle:api-write'])->group(function () {
        Route::post('/san-pham/{sanPham}/danh-gia', [ReviewController::class, 'store']);
        Route::patch('/danh-gia/{danhGia}', [ReviewController::class, 'update']);
    });
});
