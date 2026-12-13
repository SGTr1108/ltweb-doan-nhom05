<?php

declare(strict_types=1);

use App\Http\Controllers\Api\GioHangApiController;
use App\Http\Controllers\GioHangController;
use App\Http\Middleware\EnsureCartEligible;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Cart and Coupons - Linh
|--------------------------------------------------------------------------
| PG04, API03-API08
*/

Route::middleware([EnsureCartEligible::class])->group(function (): void {
    Route::get('/gio-hang', [GioHangController::class, 'index'])
        ->name('gio-hang.index');

    Route::post('/gio-hang/them', [GioHangApiController::class, 'store'])->middleware('throttle:api-write')->name('cart.store');
    Route::patch('/gio-hang/{id}', [GioHangApiController::class, 'update'])->whereNumber('id')->middleware('throttle:api-write')->name('cart.update');
    Route::delete('/gio-hang/{id}', [GioHangApiController::class, 'destroy'])->whereNumber('id')->middleware('throttle:api-write')->name('cart.destroy');

    Route::prefix('/api/v1')->name('api.')->group(function (): void {
        Route::get('/gio-hang', [GioHangApiController::class, 'show'])
            ->middleware('throttle:api-read')
            ->name('gio-hang.show');

        Route::post('/gio-hang', [GioHangApiController::class, 'store'])
            ->middleware('throttle:api-write')
            ->name('gio-hang.store');

        Route::patch('/gio-hang/{id}', [GioHangApiController::class, 'update'])
            ->whereNumber('id')
            ->middleware('throttle:api-write')
            ->name('gio-hang.update');

        Route::delete('/gio-hang/{id}', [GioHangApiController::class, 'destroy'])
            ->whereNumber('id')
            ->middleware('throttle:api-write')
            ->name('gio-hang.destroy');
    });
});

Route::prefix('/api/v1')
    ->name('api.')
    ->middleware(['auth', 'active', 'customer'])
    ->group(function (): void {
        Route::post('/ma-giam-gia/ap-dung', [GioHangApiController::class, 'applyCoupon'])
            ->middleware('throttle:api-write')
            ->name('ma-giam-gia.ap-dung');

        Route::delete('/ma-giam-gia/{id}', [GioHangApiController::class, 'removeCoupon'])
            ->whereNumber('id')
            ->middleware('throttle:api-write')
            ->name('ma-giam-gia.destroy');
    });

Route::middleware(['auth', 'active', 'customer', 'throttle:api-write'])->group(function () {
    Route::post('/gio-hang/ma', [GioHangApiController::class, 'applyCoupon'])->name('cart.apply');
    Route::delete('/gio-hang/ma/{id}', [GioHangApiController::class, 'removeCoupon'])->whereNumber('id')->name('cart.remove');
});
