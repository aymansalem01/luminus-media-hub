<?php

use App\Http\Controllers\Academy\HomeController;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/locale/{locale}', function (string $locale) {
    abort_unless(in_array($locale, SetLocale::SUPPORTED, true), 404);

    session(['locale' => $locale]);

    return back(fallback: route('home'));
})->name('locale.switch');

Route::middleware(['auth', 'verified'])->group(function () {
    // The starter-kit dashboard is replaced by the learner dashboard.
    Route::redirect('dashboard', 'my-learning')->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/academy.php';
require __DIR__.'/admin.php';
