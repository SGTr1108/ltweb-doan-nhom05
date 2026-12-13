<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/dang-nhap', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/dang-nhap', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.submit');

    Route::get('/dang-ky', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/dang-ky', [AuthController::class, 'register'])
        ->middleware('throttle:register')
        ->name('register.submit');

    Route::get('/quen-mat-khau', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/quen-mat-khau', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:5,1,forgot:')->name('password.email');

    Route::get('/dat-lai-mat-khau/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/dat-lai-mat-khau', [PasswordResetController::class, 'resetPassword'])->middleware('throttle:5,1,reset:')->name('password.store');
});

Route::post('/dang-xuat', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');
