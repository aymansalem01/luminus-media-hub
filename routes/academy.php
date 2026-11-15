<?php

use App\Http\Controllers\Academy\CatalogController;
use App\Http\Controllers\Academy\ContentController;
use App\Http\Controllers\Academy\CourseController;
use App\Http\Controllers\Academy\EnrollmentController;
use App\Http\Controllers\Academy\HomeController;
use App\Http\Controllers\Academy\JoinController;
use App\Http\Controllers\Academy\LearningController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public catalog
|--------------------------------------------------------------------------
*/

Route::get('/short-courses', HomeController::class)->name('academy.home');
Route::get('/short-courses/courses', [CatalogController::class, 'index'])->name('academy.catalog');
Route::get('/short-courses/courses/{course:slug}', [CatalogController::class, 'show'])->name('academy.course');

// Self sign-up, only on courses where staff switched it on. Throttled against abuse.
Route::get('/short-courses/courses/{course:slug}/join', [JoinController::class, 'create'])->name('academy.join');
Route::post('/short-courses/courses/{course:slug}/join', [JoinController::class, 'store'])->middleware('throttle:6,1')->name('academy.join.store');
Route::post('/short-courses/courses/{course:slug}/request', [JoinController::class, 'request'])->middleware(['auth', 'verified', 'throttle:6,1'])->name('academy.join.request');

/*
|--------------------------------------------------------------------------
| Learner area
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/short-courses/my-learning', [LearningController::class, 'dashboard'])->name('academy.learn.dashboard');

    Route::prefix('short-courses/learn/{course:slug}')->group(function () {
        Route::get('/', [LearningController::class, 'course'])->name('academy.learn.course');
        Route::get('/lesson/{lesson}', [LearningController::class, 'lesson'])->name('academy.learn.lesson');
        Route::post('/lesson/{lesson}/complete', [LearningController::class, 'complete'])->name('academy.learn.complete');
        Route::get('/lesson/{lesson}/attachment', [LearningController::class, 'attachment'])->name('academy.learn.attachment');
        Route::get('/lesson/{lesson}/media', [LearningController::class, 'media'])->name('academy.learn.media');
    });
});

/*
|--------------------------------------------------------------------------
| Management area
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified'])->prefix('short-courses/manage')->group(function () {
    Route::get('/', [CourseController::class, 'index'])->name('academy.manage.index');

    Route::get('/courses/new', [CourseController::class, 'create'])->name('academy.manage.create');
    Route::post('/courses', [CourseController::class, 'store'])->name('academy.manage.store');
    Route::get('/courses/{course}/edit', [CourseController::class, 'edit'])->name('academy.manage.edit');
    Route::put('/courses/{course}', [CourseController::class, 'update'])->name('academy.manage.update');

    Route::prefix('courses/{course}')->group(function () {
        Route::get('/content', [ContentController::class, 'index'])->name('academy.manage.content');

        Route::post('/modules', [ContentController::class, 'storeModule'])->name('academy.manage.modules.store');
        Route::put('/modules/{module}', [ContentController::class, 'updateModule'])->name('academy.manage.modules.update');
        Route::post('/modules/{module}/move', [ContentController::class, 'moveModule'])->name('academy.manage.modules.move');
        Route::delete('/modules/{module}', [ContentController::class, 'destroyModule'])->name('academy.manage.modules.destroy');

        Route::post('/modules/{module}/lessons', [ContentController::class, 'storeLesson'])->name('academy.manage.lessons.store');
        Route::get('/lessons/{lesson}/edit', [ContentController::class, 'editLesson'])->name('academy.manage.lessons.edit');
        Route::put('/lessons/{lesson}', [ContentController::class, 'updateLesson'])->name('academy.manage.lessons.update');
        Route::get('/lessons/{lesson}/download', [ContentController::class, 'downloadLesson'])->name('academy.manage.lessons.download');
    });

    Route::get('/enrollments', [EnrollmentController::class, 'index'])->name('academy.manage.enrollments');
    Route::post('/enrollments', [EnrollmentController::class, 'store'])->name('academy.manage.enrollments.store');
    Route::post('/enrollments/{enrollment}/approve', [EnrollmentController::class, 'approve'])->name('academy.manage.enrollments.approve');
    Route::delete('/enrollments/{enrollment}', [EnrollmentController::class, 'destroy'])->name('academy.manage.enrollments.destroy');
});
