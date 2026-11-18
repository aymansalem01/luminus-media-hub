<?php

use App\Enums\AccountType;
use App\Http\Controllers\Admin\LandingController;
use App\Http\Middleware\SetLocale;
use App\Models\Tool;
use App\Support\Landing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// The hub's front door: introduces the two main sections, School LMS and Short Courses.
Route::get('/', fn () => view('hub.home', [
    'c' => Landing::content(app()->getLocale()),
    'images' => Landing::images(),
    'isSample' => Landing::isSample(),
]))->name('home');

// Uploaded home page images (public).
Route::get('/media/landing/{file}', [LandingController::class, 'media'])
    ->where('file', '[A-Za-z0-9]{40}\.(jpg|jpeg|png|webp)')->name('landing.media');

// Tools: the third main section (ATHEER, the Film Simulation, future apps).
Route::get('/tools', fn () => view('hub.tools', ['tools' => Tool::query()->active()->get()]))->name('tools.index');

Route::get('/locale/{locale}', function (string $locale) {
    abort_unless(in_array($locale, SetLocale::SUPPORTED, true), 404);

    session(['locale' => $locale]);

    return back(fallback: route('home'));
})->name('locale.switch');

Route::middleware(['auth', 'verified'])->group(function () {
    // After sign-in, everyone lands in their own part of the hub.
    Route::get('dashboard', function (Request $request) {
        return redirect()->route(match ($request->user()->account_type) {
            AccountType::SchoolStudent, AccountType::Staff => 'lms.home',
            AccountType::ShortCourseStudent => 'academy.learn.dashboard',
            AccountType::Buyer => 'home',
        });
    })->name('dashboard');

    // The bell.
    Route::get('notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [\App\Http\Controllers\NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('notifications/{id}', [\App\Http\Controllers\NotificationController::class, 'open'])->whereUuid('id')->name('notifications.open');
});

require __DIR__.'/settings.php';
require __DIR__.'/academy.php';
require __DIR__.'/admin.php';
require __DIR__.'/lms.php';
require __DIR__.'/atheer.php';
