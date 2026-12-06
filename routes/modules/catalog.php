<?php

use App\Http\Controllers\HomeController;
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
