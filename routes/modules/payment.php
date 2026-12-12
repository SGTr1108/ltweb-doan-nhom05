<?php

use App\Http\Controllers\MoMoController;
use App\Http\Controllers\RefundController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Payment - Luy
|--------------------------------------------------------------------------
| PG11, API14-API17
|
| GET  /thanh-toan/ket-qua
| POST /thanh-toan/momo/khoi-tao
| POST /thanh-toan/momo/ipn
| GET  /thanh-toan/momo/return
| POST /admin/giao-dich/{id}/hoan-tien
|
| Payment initiation: auth, active, customer, throttle:payment.
| Refund: auth, active, admin, throttle:payment.
| IPN: exact CSRF exception; mandatory signature verification.
| Return query is not proof of payment.
*/

Route::post('/thanh-toan/momo/khoi-tao', [MoMoController::class, 'create'])
    ->middleware(['auth', 'active', 'customer', 'throttle:payment'])->name('momo.create');
Route::post('/thanh-toan/momo/ipn', [MoMoController::class, 'ipn'])->name('momo.ipn');
Route::get('/thanh-toan/momo/return', [MoMoController::class, 'redirectResult'])->name('momo.return');
Route::get('/thanh-toan/ket-qua', [MoMoController::class, 'result'])->name('momo.result');

Route::middleware(['auth', 'active', 'admin', 'throttle:payment'])->group(function () {
    Route::post('/admin/giao-dich/{id}/hoan-tien/operation', [RefundController::class, 'issue'])
        ->whereNumber('id')->name('momo.refund.issue');
    Route::post('/admin/giao-dich/{id}/hoan-tien', RefundController::class)
        ->whereNumber('id')->name('momo.refund');
});
