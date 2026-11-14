<?php

use App\Enums\AccountType;
use App\Http\Middleware\SetLocale;
use App\Models\Tool;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// The hub's front door: introduces the two main sections, School LMS and Short Courses.
Route::view('/', 'hub.home')->name('home');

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
