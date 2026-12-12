<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProductApiController;
use App\Http\Controllers\ProductIndexController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Catalog - Luy
|--------------------------------------------------------------------------
| PG01, PG02
| API01, API02
|
| GET /san-pham
| GET /api/v1/san-pham
| GET /api/v1/san-pham/{id}
|
| Public access; API reads use throttle:api-read.
*/

Route::get('/', HomeController::class)->name('home');
Route::get('/san-pham', ProductIndexController::class)->name('catalog.index');

Route::prefix('api/v1/san-pham')->middleware('throttle:api-read')->group(function () {
    Route::get('/', [ProductApiController::class, 'index'])->name('api.products.index');
    Route::get('/{id}', [ProductApiController::class, 'show'])->whereNumber('id')->name('api.products.show');
});
