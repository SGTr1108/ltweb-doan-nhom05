<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

// Route đăng nhập phục vụ kiểm thử API (đã được miễn trừ CSRF theo nhánh api/*)
Route::middleware(['web'])->post('/login', [AuthController::class, 'login']);

// FR92: API gửi đánh giá có xác thực (trả về JSON 201, 401, 403, 409, 422)
Route::middleware(['web', 'auth'])->group(function () {
    Route::post('/products/{id}/reviews', [ReviewController::class, 'store'])
        ->name('api.products.reviews.store');
});
