<?php

use App\Http\Controllers\Admin\LandingController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Account administration (admins only, checked in the controller)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/home-page', [LandingController::class, 'edit'])->name('landing.edit');
    Route::put('/home-page', [LandingController::class, 'update'])->name('landing.update');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/new', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::post('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
    Route::post('/users/{user}/resend-set-password', [UserController::class, 'resendSetPassword'])->name('users.resend');
    Route::put('/users/{user}/password', [UserController::class, 'setPassword'])->name('users.password.update');
    Route::post('/users/{user}/grants', [UserController::class, 'storeGrant'])->name('users.grants.store');
    Route::delete('/users/{user}/grants/{grant}', [UserController::class, 'revokeGrant'])->name('users.grants.destroy');
});
