<?php

use App\Http\Controllers\Account\AddressController;
use App\Http\Controllers\Account\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->prefix('tai-khoan')->name('account.')->group(function () {
    Route::get('/', [ProfileController::class, 'edit'])->name('profile');
    Route::put('/', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/doi-mat-khau', [ProfileController::class, 'updatePassword'])->name('password.update');

    Route::get('/dia-chi', [AddressController::class, 'index'])->name('addresses.index');
    Route::post('/dia-chi', [AddressController::class, 'store'])->name('addresses.store');
    Route::put('/dia-chi/{diaChi}', [AddressController::class, 'update'])->name('addresses.update');
    Route::delete('/dia-chi/{diaChi}', [AddressController::class, 'destroy'])->name('addresses.destroy');
    Route::patch('/dia-chi/{diaChi}/mac-dinh', [AddressController::class, 'setDefault'])->name('addresses.default');
});
