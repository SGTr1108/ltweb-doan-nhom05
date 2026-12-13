<?php

use App\Http\Controllers\Account\AddressController;
use App\Http\Controllers\Account\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active'])->prefix('tai-khoan')->name('account.')->group(function () {
    Route::get('/', [ProfileController::class, 'edit'])->middleware('customer')->name('profile');
    Route::put('/', [ProfileController::class, 'update'])->middleware('customer')->name('profile.update');
    Route::put('/doi-mat-khau', [ProfileController::class, 'updatePassword'])->name('password.update');

    Route::get('/dia-chi', [AddressController::class, 'index'])->middleware('customer')->name('addresses.index');
    Route::post('/dia-chi', [AddressController::class, 'store'])->middleware('customer')->name('addresses.store');
    Route::put('/dia-chi/{diaChi}', [AddressController::class, 'update'])->middleware('customer')->name('addresses.update');
    Route::delete('/dia-chi/{diaChi}', [AddressController::class, 'destroy'])->middleware('customer')->name('addresses.destroy');
    Route::patch('/dia-chi/{diaChi}/mac-dinh', [AddressController::class, 'setDefault'])->middleware('customer')->name('addresses.default');
});
