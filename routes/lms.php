<?php

use App\Http\Controllers\Lms\AdminController;
use App\Http\Controllers\Lms\AnalyticsController;
use App\Http\Controllers\Lms\AssignmentController;
use App\Http\Controllers\Lms\ContentController;
use App\Http\Controllers\Lms\CourseController;
use App\Http\Controllers\Lms\DiscussionController;
use App\Http\Controllers\Lms\GradeController;
use App\Http\Controllers\Lms\PortfolioController;
use App\Http\Controllers\Lms\QuizController;
use App\Http\Controllers\Lms\RosterController;
use App\Http\Controllers\Lms\TermController;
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
    Route::get('/manage/programs', [AdminController::class, 'programs'])->name('admin.programs');
    Route::post('/manage/programs', [AdminController::class, 'storeProgram'])->name('admin.programs.store');
    Route::put('/manage/programs/{program}', [AdminController::class, 'updateProgram'])->name('admin.programs.update');
    Route::delete('/manage/programs/{program}', [AdminController::class, 'destroyProgram'])->name('admin.programs.destroy');
    Route::post('/manage/courses/status', [AdminController::class, 'bulkStatus'])->name('admin.status');
    Route::get('/manage/imports', [AdminController::class, 'imports'])->name('admin.imports');
    Route::get('/manage/terms', [TermController::class, 'index'])->name('admin.terms');
    Route::post('/manage/semesters', [TermController::class, 'storeSemester'])->name('admin.terms.semesters.store');
    Route::put('/manage/semesters/{semester}', [TermController::class, 'updateSemester'])->name('admin.terms.semesters.update');
    Route::delete('/manage/semesters/{semester}', [TermController::class, 'destroySemester'])->name('admin.terms.semesters.destroy');
    Route::post('/manage/intakes', [TermController::class, 'storeIntake'])->name('admin.terms.intakes.store');
    Route::put('/manage/intakes/{intake}', [TermController::class, 'updateIntake'])->name('admin.terms.intakes.update');
    Route::delete('/manage/intakes/{intake}', [TermController::class, 'destroyIntake'])->name('admin.terms.intakes.destroy');
    Route::get('/manage/open-semester', [TermController::class, 'open'])->name('admin.open');
    Route::post('/manage/open-semester', [TermController::class, 'openStore'])->name('admin.open.store');
    Route::get('/manage/templates/{type}', [AdminController::class, 'template'])->name('admin.template');
    Route::post('/manage/import/programs', [AdminController::class, 'importPrograms'])->name('admin.import.programs');
    Route::post('/manage/import/courses', [AdminController::class, 'importCourses'])->name('admin.import.courses');
    Route::post('/manage/import/students', [AdminController::class, 'importStudents'])->name('admin.import.students');
    Route::get('/manage/courses/{course}', [AdminController::class, 'edit'])->name('admin.course');
    Route::put('/manage/courses/{course}', [AdminController::class, 'update'])->name('admin.update');
    Route::post('/manage/courses/{course}/{kind}', [AdminController::class, 'addMember'])->name('admin.members.add');
    Route::delete('/manage/courses/{course}/{kind}/{user}', [AdminController::class, 'removeMember'])->name('admin.members.remove');

    Route::post('/view-mode', [CourseController::class, 'viewMode'])->name('view-mode');
    Route::post('/announcements', [DiscussionController::class, 'announce'])->middleware('throttle:20,1')->name('announcements.store');
    Route::post('/announcements/{announcement}/dismiss', [DiscussionController::class, 'dismiss'])->name('announcements.dismiss');
    Route::delete('/announcements/{announcement}', [DiscussionController::class, 'destroyAnnouncement'])->name('announcements.destroy');
    Route::get('/courses', [CourseController::class, 'courses'])->name('courses');
    Route::get('/live', [CourseController::class, 'live'])->name('live');
    Route::get('/assignments', [AssignmentController::class, 'mine'])->name('assignments.mine');
    Route::get('/grading', [AssignmentController::class, 'queue'])->name('grading.queue');
    Route::get('/roster', [RosterController::class, 'index'])->name('roster');
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics');
    Route::get('/portfolio', [PortfolioController::class, 'mine'])->name('portfolio.mine');
    Route::post('/portfolio', [PortfolioController::class, 'store'])->middleware('throttle:20,1')->name('portfolio.store');
    Route::get('/portfolio/items/{item}/file', [PortfolioController::class, 'file'])->name('portfolio.file');
    Route::put('/portfolio/items/{item}', [PortfolioController::class, 'update'])->name('portfolio.update');
    Route::delete('/portfolio/items/{item}', [PortfolioController::class, 'destroy'])->name('portfolio.destroy');
    Route::get('/portfolio/{student}', [PortfolioController::class, 'show'])->whereNumber('student')->name('portfolio.show');

    // Courses
    Route::prefix('courses/{course}')->group(function () {
        Route::get('/', [CourseController::class, 'show'])->name('course');
        Route::get('/live', [CourseController::class, 'courseLive'])->name('course.live');
        Route::get('/content', [ContentController::class, 'index'])->name('course.content');
        Route::get('/lessons/{lesson}', [ContentController::class, 'lesson'])->name('lesson');
        Route::get('/topics/{topic}', [ContentController::class, 'topic'])->name('topic');
        Route::get('/topics/{topic}/file', [ContentController::class, 'file'])->name('topic.file');
        Route::get('/live/{session}/join', [CourseController::class, 'join'])->name('live.join');

        // Assignments and submissions
        Route::get('/assignments', [AssignmentController::class, 'index'])->name('assignments');
        Route::get('/assignments/new', [AssignmentController::class, 'create'])->name('assignments.create');
        Route::post('/assignments', [AssignmentController::class, 'store'])->name('assignments.store');
        Route::get('/assignments/{assignment}', [AssignmentController::class, 'show'])->name('assignment');
        Route::get('/assignments/{assignment}/attachment', [AssignmentController::class, 'attachment'])->name('assignments.attachment');
        Route::get('/assignments/{assignment}/edit', [AssignmentController::class, 'edit'])->name('assignments.edit');
        Route::put('/assignments/{assignment}', [AssignmentController::class, 'update'])->name('assignments.update');
        Route::delete('/assignments/{assignment}', [AssignmentController::class, 'destroy'])->name('assignments.destroy');
        Route::post('/assignments/{assignment}/submit', [AssignmentController::class, 'submit'])->middleware('throttle:20,1')->name('assignments.submit');
        Route::get('/assignments/{assignment}/submissions/{submission}/file', [AssignmentController::class, 'file'])->name('assignments.file');
        Route::get('/assignments/{assignment}/submissions/{submission}/grade', [AssignmentController::class, 'grade'])->name('assignments.grade');
        Route::post('/assignments/{assignment}/submissions/{submission}/grade', [AssignmentController::class, 'saveGrade'])->name('assignments.grade.save');

        // Quizzes
        Route::get('/quizzes', [QuizController::class, 'index'])->name('quizzes');
        Route::get('/quizzes/new', [QuizController::class, 'create'])->name('quizzes.create');
        Route::post('/quizzes', [QuizController::class, 'store'])->name('quizzes.store');
        Route::get('/quizzes/{quiz}', [QuizController::class, 'show'])->name('quiz');
        Route::get('/quizzes/{quiz}/edit', [QuizController::class, 'edit'])->name('quizzes.edit');
        Route::put('/quizzes/{quiz}', [QuizController::class, 'update'])->name('quizzes.update');
        Route::delete('/quizzes/{quiz}', [QuizController::class, 'destroy'])->name('quizzes.destroy');
        Route::post('/quizzes/{quiz}/questions', [QuizController::class, 'storeQuestion'])->name('quizzes.questions.store');
        Route::delete('/quizzes/{quiz}/questions/{question}', [QuizController::class, 'destroyQuestion'])->name('quizzes.questions.destroy');
        Route::get('/quizzes/{quiz}/results', [QuizController::class, 'results'])->name('quizzes.results');
        Route::post('/quizzes/{quiz}/release', [QuizController::class, 'release'])->name('quizzes.release');
        Route::post('/quizzes/{quiz}/start', [QuizController::class, 'start'])->middleware('throttle:20,1')->name('quizzes.start');
        Route::get('/quizzes/{quiz}/attempts/{attempt}/take', [QuizController::class, 'take'])->name('quizzes.take');
        Route::post('/quizzes/{quiz}/attempts/{attempt}/submit', [QuizController::class, 'submit'])->name('quizzes.submit');
        Route::get('/quizzes/{quiz}/attempts/{attempt}', [QuizController::class, 'attempt'])->name('quizzes.attempt');
        Route::post('/quizzes/{quiz}/attempts/{attempt}/mark', [QuizController::class, 'mark'])->name('quizzes.mark');

        // Rubrics, gradebook, my grades
        Route::get('/rubrics', [GradeController::class, 'rubrics'])->name('rubrics');
        Route::get('/rubrics/new', [GradeController::class, 'createRubric'])->name('rubrics.create');
        Route::post('/rubrics', [GradeController::class, 'storeRubric'])->name('rubrics.store');
        Route::post('/rubrics/import', [GradeController::class, 'importRubric'])->name('rubrics.import');
        Route::get('/rubrics/{rubric}/edit', [GradeController::class, 'editRubric'])->name('rubrics.edit');
        Route::put('/rubrics/{rubric}', [GradeController::class, 'updateRubric'])->name('rubrics.update');
        Route::delete('/rubrics/{rubric}', [GradeController::class, 'destroyRubric'])->name('rubrics.destroy');
        Route::get('/grading', [GradeController::class, 'gradebook'])->name('grading');
        Route::post('/grading/items', [GradeController::class, 'saveItems'])->name('grading.items');
        Route::delete('/grading/items/{item}', [GradeController::class, 'destroyItem'])->name('grading.items.destroy');
        Route::post('/grading/scores', [GradeController::class, 'saveScores'])->name('grading.scores');
        Route::get('/grades', [GradeController::class, 'myGrades'])->name('grades');

        // Discussions
        Route::get('/discussions', [DiscussionController::class, 'index'])->name('discussions');
        Route::post('/discussions', [DiscussionController::class, 'store'])->middleware('throttle:20,1')->name('discussions.store');
        Route::get('/discussions/{topic}', [DiscussionController::class, 'show'])->name('discussions.show');
        Route::post('/discussions/{topic}/replies', [DiscussionController::class, 'reply'])->middleware('throttle:30,1')->name('discussions.reply');
        Route::post('/discussions/{topic}/toggle', [DiscussionController::class, 'toggle'])->name('discussions.toggle');
        Route::delete('/discussions/{topic}', [DiscussionController::class, 'destroy'])->name('discussions.destroy');
        Route::delete('/discussions/{topic}/replies/{reply}', [DiscussionController::class, 'destroyReply'])->name('discussions.replies.destroy');

        // Instructors and admins only (policy "teach")
        Route::get('/roster', [RosterController::class, 'course'])->name('course.roster');
        Route::get('/progress', [RosterController::class, 'progress'])->name('course.progress');
        Route::post('/roster', [RosterController::class, 'add'])->name('course.roster.add');
        Route::post('/roster/{student}/withdraw', [RosterController::class, 'withdraw'])->name('course.roster.withdraw');
        Route::post('/roster/{student}/reinstate', [RosterController::class, 'reinstate'])->name('course.roster.reinstate');
        Route::get('/admin', [ContentController::class, 'admin'])->name('course.admin');
        Route::post('/admin/duplicate', [ContentController::class, 'duplicate'])->name('course.duplicate');
        Route::get('/content/export', [ContentController::class, 'export'])->name('content.export');
        Route::post('/content/import', [ContentController::class, 'import'])->name('content.import');
        Route::post('/content/copy', [ContentController::class, 'copy'])->name('content.copy');
        Route::post('/lessons', [ContentController::class, 'storeLesson'])->name('lessons.store');
        Route::put('/lessons/{lesson}', [ContentController::class, 'updateLesson'])->name('lessons.update');
        Route::post('/lessons/{lesson}/move', [ContentController::class, 'moveLesson'])->name('lessons.move');
        Route::delete('/lessons/{lesson}', [ContentController::class, 'destroyLesson'])->name('lessons.destroy');
        Route::get('/lessons/{lesson}/topics/new', [ContentController::class, 'createTopic'])->name('topics.create');
        Route::post('/lessons/{lesson}/topics', [ContentController::class, 'storeTopic'])->name('topics.store');
        Route::get('/topics/{topic}/edit', [ContentController::class, 'editTopic'])->name('topics.edit');
        Route::put('/topics/{topic}', [ContentController::class, 'updateTopic'])->name('topics.update');
        Route::post('/topics/{topic}/move', [ContentController::class, 'moveTopic'])->name('topics.move');
        Route::delete('/topics/{topic}', [ContentController::class, 'destroyTopic'])->name('topics.destroy');
        Route::post('/live', [CourseController::class, 'storeLive'])->name('live.store');
        Route::put('/live/{session}', [CourseController::class, 'updateLive'])->name('live.update');
        Route::delete('/live/{session}', [CourseController::class, 'destroyLive'])->name('live.destroy');
    });
});
