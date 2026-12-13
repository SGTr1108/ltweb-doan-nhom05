<?php

use App\Http\Controllers\Api\DeliveryController;
use App\Http\Controllers\ContactController;
use Illuminate\Support\Facades\Route;

Route::get('/gioi-thieu', [ContactController::class, 'about'])->name('pages.about');
Route::get('/lien-he', [ContactController::class, 'showContactForm'])->name('pages.contact');
Route::post('/lien-he', [ContactController::class, 'submitContact'])->middleware('throttle:contact');

Route::middleware(['auth', 'active', 'customer', 'throttle:api-write'])->post('/api/v1/giao-hang/tinh-phi', [DeliveryController::class, 'quote'])->name('api.delivery.quote');
