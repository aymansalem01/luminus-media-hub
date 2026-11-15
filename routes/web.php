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

// School LMS entry. The LMS itself is built in a later step.
Route::view('/lms', 'hub.lms')->name('lms.home');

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
});

require __DIR__.'/settings.php';
require __DIR__.'/academy.php';
require __DIR__.'/admin.php';
