<?php

declare(strict_types=1);

use App\Http\Controllers\DonHangController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Checkout and Orders - Linh
|--------------------------------------------------------------------------
| PG09, PG10, PG12, PG13
*/

Route::middleware(['auth', 'active', 'customer'])->group(function (): void {
    Route::get('/dat-hang', [DonHangController::class, 'create'])
        ->name('dat-hang.create');

    Route::post('/dat-hang/xac-nhan', [DonHangController::class, 'store'])->middleware('throttle:checkout')->name('dat-hang.preview');

    Route::post('/dat-hang', [DonHangController::class, 'store'])
        ->middleware('throttle:checkout')
        ->name('dat-hang.store');

    Route::get('/dat-hang/ket-qua/{ma}', [DonHangController::class, 'result'])
        ->name('dat-hang.ket-qua');

    Route::get('/don-hang', [DonHangController::class, 'index'])
        ->name('don-hang.index');

    Route::get('/don-hang/{ma}/thanh-toan', [DonHangController::class, 'payment'])->name('don-hang.payment');

    Route::get('/don-hang/{ma}', [DonHangController::class, 'show'])
        ->name('don-hang.show');

    Route::post('/don-hang/{ma}/huy', [DonHangController::class, 'cancel'])
        ->name('don-hang.cancel');
});
