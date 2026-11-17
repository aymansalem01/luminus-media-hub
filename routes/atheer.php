<?php

use App\Http\Controllers\Atheer\ProjectController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| ATHEER on the web. Every permission is checked in the controllers via
| AtheerProjectPolicy.
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified'])->prefix('atheer')->name('atheer.')->group(function () {
    Route::get('/', [ProjectController::class, 'index'])->name('index');
    Route::post('/projects', [ProjectController::class, 'store'])->middleware('throttle:20,1')->name('store');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('project');
    Route::put('/projects/{project}', [ProjectController::class, 'update'])->name('update');
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('destroy');
    Route::get('/projects/{project}/sharing', [ProjectController::class, 'sharing'])->name('sharing');
    Route::post('/projects/{project}/sharing', [ProjectController::class, 'invite'])->middleware('throttle:30,1')->name('invite');
    Route::put('/projects/{project}/sharing/{member}', [ProjectController::class, 'updateMember'])->name('member.update');
    Route::delete('/projects/{project}/sharing/{member}', [ProjectController::class, 'removeMember'])->name('member.remove');
});
