<?php

use App\Http\Controllers\SePayWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/sepay', SePayWebhookController::class);
