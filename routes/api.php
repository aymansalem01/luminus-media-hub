<?php

use App\Http\Controllers\Api\AppAuthController;
use App\Http\Middleware\AppApiCors;
use Illuminate\Support\Facades\Route;

// App sign-in (Film Simulation). Same paths as the old OneAuth server.
Route::prefix('app')->middleware(AppApiCors::class)->group(function () {
    Route::match(['POST', 'OPTIONS'], '/login', [AppAuthController::class, 'login']);
    Route::match(['POST', 'OPTIONS'], '/check', [AppAuthController::class, 'check']);
    Route::get('/public-key', [AppAuthController::class, 'publicKey']);
});
