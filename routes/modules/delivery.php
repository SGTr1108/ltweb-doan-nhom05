<?php

use App\Http\Controllers\Api\DeliveryController;
use App\Http\Controllers\ContactController;
use App\Models\DiaChi;
use App\Models\KhuKyTucXa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/gioi-thieu', [ContactController::class, 'about'])->name('pages.about');
Route::get('/lien-he', [ContactController::class, 'showContactForm'])->name('pages.contact');
Route::post('/lien-he', [ContactController::class, 'submitContact']);

// Trang Giỏ hàng & Mô phỏng tính phí giao hàng (TR15, TR16, TR17)
Route::get('/gio-hang', function (Request $request) {
    $ktxList = KhuKyTucXa::where('trang_thai', 1)->get();
    $addresses = $request->user()
        ? DiaChi::where('user_id', $request->user()->id)->orderByDesc('la_mac_dinh')->get()
        : collect();

    return view('pages.cart-delivery', compact('ktxList', 'addresses'));
})->name('cart.index');

Route::middleware('auth')->post('/api/v1/giao-hang/tinh-phi', [DeliveryController::class, 'quote'])->name('api.delivery.quote');
