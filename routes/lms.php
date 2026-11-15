<?php

use App\Http\Controllers\Lms\AdminController;
use App\Http\Controllers\Lms\CourseController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| College LMS. Every permission is checked in the controllers via LmsCoursePolicy.
|--------------------------------------------------------------------------
*/

Route::get('/lms', [CourseController::class, 'dashboard'])->name('lms.home');

Route::middleware(['auth', 'verified'])->prefix('lms')->name('lms.')->group(function () {
    // Admin setup
    Route::get('/manage', [AdminController::class, 'index'])->name('admin.index');
    Route::post('/manage/courses', [AdminController::class, 'store'])->name('admin.store');
    Route::post('/manage/programs', [AdminController::class, 'storeProgram'])->name('admin.programs.store');
    Route::get('/manage/templates/{type}', [AdminController::class, 'template'])->name('admin.template');
    Route::post('/manage/import/courses', [AdminController::class, 'importCourses'])->name('admin.import.courses');
    Route::post('/manage/import/students', [AdminController::class, 'importStudents'])->name('admin.import.students');
    Route::get('/manage/courses/{course}', [AdminController::class, 'edit'])->name('admin.course');
    Route::put('/manage/courses/{course}', [AdminController::class, 'update'])->name('admin.update');
    Route::post('/manage/courses/{course}/{kind}', [AdminController::class, 'addMember'])->name('admin.members.add');
    Route::delete('/manage/courses/{course}/{kind}/{user}', [AdminController::class, 'removeMember'])->name('admin.members.remove');

    Route::get('/courses', [CourseController::class, 'courses'])->name('courses');
    Route::get('/live', [CourseController::class, 'live'])->name('live');

    // Courses
    Route::prefix('courses/{course}')->group(function () {
        Route::get('/', [CourseController::class, 'show'])->name('course');
        Route::get('/live', [CourseController::class, 'courseLive'])->name('course.live');
        Route::get('/content', [CourseController::class, 'courseContent'])->name('course.content');
        Route::get('/topics/{topic}', [CourseController::class, 'topic'])->name('topic');
        Route::get('/topics/{topic}/file', [CourseController::class, 'download'])->name('topic.file');
        Route::get('/live/{session}/join', [CourseController::class, 'join'])->name('live.join');

        // Instructors and admins only (policy "teach")
        Route::post('/lessons', [CourseController::class, 'storeLesson'])->name('lessons.store');
        Route::put('/lessons/{lesson}', [CourseController::class, 'updateLesson'])->name('lessons.update');
        Route::delete('/lessons/{lesson}', [CourseController::class, 'destroyLesson'])->name('lessons.destroy');
        Route::get('/lessons/{lesson}/topics/new', [CourseController::class, 'createTopic'])->name('topics.create');
        Route::post('/lessons/{lesson}/topics', [CourseController::class, 'storeTopic'])->name('topics.store');
        Route::get('/topics/{topic}/edit', [CourseController::class, 'editTopic'])->name('topics.edit');
        Route::put('/topics/{topic}', [CourseController::class, 'updateTopic'])->name('topics.update');
        Route::delete('/topics/{topic}', [CourseController::class, 'destroyTopic'])->name('topics.destroy');
        Route::post('/live', [CourseController::class, 'storeLive'])->name('live.store');
        Route::put('/live/{session}', [CourseController::class, 'updateLive'])->name('live.update');
        Route::delete('/live/{session}', [CourseController::class, 'destroyLive'])->name('live.destroy');
    });
});
