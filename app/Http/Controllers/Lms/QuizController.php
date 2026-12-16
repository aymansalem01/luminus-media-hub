<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\Lms\Course;
use App\Models\Lms\GradeEntry;
use App\Models\Lms\Quiz;
use App\Models\Lms\QuizAttempt;
use App\Models\Lms\QuizQuestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Quizzes: instructors build them and review results; students take them.
 * Scoring always happens on the server and the answer key never reaches a student.
 */
class QuizController extends Controller
{
    private const MAX_OPTIONS = 5;

    public function index(Request $request, Course $course): View
    {
        Gate::authorize('view', $course);
        $canTeach = Gate::allows('teach', $course);
        $user = $request->user();

        $quizzes = $course->quizzes()
            ->when(! $canTeach, fn ($q) => $q->where('status', 'published'))
            ->withCount('questions')
            ->with(['attempts' => fn ($q) => $canTeach ? $q->whereNotNull('submitted_at') : $q->where('student_id', $user->id)])
            ->get();

        return view('lms.quizzes.index', compact('course', 'canTeach', 'quizzes'));
    }

    // -- Building (instructors) -------------------------------------------

    public function create(Course $course): View
    {
        Gate::authorize('teach', $course);

        return view('lms.quizzes.form', ['course' => $course, 'quiz' => null, 'maxOptions' => self::MAX_OPTIONS]);
    }

    public function store(Request $request, Course $course): RedirectResponse
    {
        Gate::authorize('teach', $course);

        $quiz = $course->quizzes()->create($this->quizData($request) + ['status' => 'draft']);

        return redirect()->route('lms.quizzes.edit', [$course, $quiz])->with('success', __('Quiz created as a draft. Add its questions, then publish it.'));
    }

    public function edit(Course $course, Quiz $quiz): View
    {
        Gate::authorize('teach', $course);
        $this->ensureIn($course, $quiz);

        return view('lms.quizzes.form', ['course' => $course, 'quiz' => $quiz->load('questions'), 'maxOptions' => self::MAX_OPTIONS]);
    }

    public function update(Request $request, Course $course, Quiz $quiz): RedirectResponse
    {
        Gate::authorize('teach', $course);
        $this->ensureIn($course, $quiz);

        $data = $this->quizData($request) + $request->validate(['status' => ['required', Rule::in(['draft', 'published'])]]);
        if ($data['status'] === 'published' && $quiz->questions()->doesntExist()) {
            return back()->withErrors(['status' => __('Add at least one question before publishing.')])->withInput();
        }
        $quiz->update($data);

        return back()->with('success', __('Quiz saved.'));
    }

    public function destroy(Course $course, Quiz $quiz): RedirectResponse
    {
        Gate::authorize('teach', $course);
        $this->ensureIn($course, $quiz);

        $quiz->delete();

        return redirect()->route('lms.quizzes', $course)->with('success', __('Quiz deleted.'));
    }

    public function storeQuestion(Request $request, Course $course, Quiz $quiz): RedirectResponse
    {
        Gate::authorize('teach', $course);
        $this->ensureIn($course, $quiz);

        if ($quiz->attempts()->exists()) {
            return back()->withErrors(['text' => __('Students have already taken this quiz, so its questions are locked.')]);
        }

        $data = $request->validate([
            'text' => ['required', 'string', 'max:5000'],
            'type' => ['required', Rule::in(QuizQuestion::TYPES)],
            'points' => ['required', 'numeric', 'min:0.25', 'max:100'],
            'options' => ['array', 'max:'.self::MAX_OPTIONS],
            'options.*' => ['nullable', 'string', 'max:500'],
            'correct' => ['nullable', 'string', 'max:8'],
            'char_limit' => ['nullable', 'integer', 'min:20', 'max:5000'],
        ]);

        $options = null;
        $correct = null;

        if ($data['type'] === 'true_false') {
            $options = [['id' => 'true', 'text' => 'True'], ['id' => 'false', 'text' => 'False']];
            $correct = ($data['correct'] ?? '') === 'false' ? 'false' : 'true';
        } elseif ($data['type'] === 'multiple_choice') {
            $options = [];
            foreach ($data['options'] ?? [] as $index => $text) {
                if (filled($text)) {
                    $options[] = ['id' => 'o'.((int) $index + 1), 'text' => $text];
                }
            }
            $correct = 'o'.((int) ($data['correct'] ?? 0) + 1);
            if (count($options) < 2 || ! collect($options)->contains('id', $correct)) {
                return back()->withErrors(['options' => __('Write at least two choices and mark one of them as correct.')])->withInput();
            }
        }

        $quiz->questions()->create([
            'text' => $data['text'], 'type' => $data['type'], 'points' => $data['points'],
            'options' => $options, 'correct_answer' => $correct,
            'char_limit' => $data['type'] === 'short_answer' ? ($data['char_limit'] ?? 500) : null,
            'position' => (int) $quiz->questions()->max('position') + 1,
        ]);
        $quiz->syncGradeItemMaximum();

        return back()->with('success', __('Question added.'));
    }

    public function destroyQuestion(Course $course, Quiz $quiz, QuizQuestion $question): RedirectResponse
    {
        Gate::authorize('teach', $course);
        $this->ensureIn($course, $quiz);
        abort_unless($question->quiz_id === $quiz->id, 404);

        if ($quiz->attempts()->exists()) {
            return back()->withErrors(['text' => __('Students have already taken this quiz, so its questions are locked.')]);
        }

        $question->delete();
        $quiz->syncGradeItemMaximum();

        return back()->with('success', __('Question deleted.'));
    }

    // -- Taking (students) ------------------------------------------------

    public function show(Request $request, Course $course, Quiz $quiz): View|RedirectResponse
    {
        Gate::authorize('view', $course);
        $this->ensureIn($course, $quiz);

        if (Gate::allows('teach', $course)) {
            return redirect()->route('lms.quizzes.results', [$course, $quiz]);
        }
        abort_unless($quiz->isPublished(), 404);

        $user = $request->user();
        $attempts = $quiz->attempts()->where('student_id', $user->id)->orderBy('id')->get();

        return view('lms.quizzes.show', [
            'course' => $course, 'quiz' => $quiz->loadCount('questions')->load('questions'), 'canTeach' => false,
            'attempts' => $attempts, 'open' => $attempts->first(fn (QuizAttempt $a) => ! $a->isSubmitted()),
            'attemptsLeft' => $quiz->attemptsLeft($user),
            'isPreview' => ! $course->hasStudent($user),
            'released' => GradeEntry::where('grade_item_id', $quiz->grade_item_id)->where('student_id', $user->id)->whereNotNull('released_at')->exists(),
        ]);
    }

    public function start(Request $request, Course $course, Quiz $quiz): RedirectResponse
    {
        Gate::authorize('participate', $course);
        $this->ensureIn($course, $quiz);
        $user = $request->user();
        abort_unless($quiz->isPublished() && $course->hasStudent($user), 403);

        if (! $quiz->isAvailable()) {
            return back()->withErrors(['quiz' => __('This quiz is not available yet. It opens at :time.', ['time' => $quiz->available_at->format('D j M Y · H:i')])]);
        }

        // One open attempt at a time, counted inside a transaction so two
        // quick clicks cannot start more attempts than allowed.
        $attempt = DB::transaction(function () use ($quiz, $user) {
            $open = $quiz->attempts()->where('student_id', $user->id)->whereNull('submitted_at')->lockForUpdate()->first();
            if ($open) {
                return $open;
            }
            if ($quiz->attemptsLeft($user) === 0) {
                return null;
            }

            return $quiz->attempts()->create(['student_id' => $user->id, 'started_at' => now()]);
        });

        if (! $attempt) {
            return back()->withErrors(['quiz' => __('You have no attempts left for this quiz.')]);
        }

        return redirect()->route('lms.quizzes.take', [$course, $quiz, $attempt]);
    }

    public function take(Request $request, Course $course, Quiz $quiz, QuizAttempt $attempt): View|RedirectResponse
    {
        Gate::authorize('view', $course);
        $this->ensureAttempt($course, $quiz, $attempt);
        abort_unless($attempt->student_id === $request->user()->id, 403);

        if ($attempt->isSubmitted()) {
            return redirect()->route('lms.quizzes.attempt', [$course, $quiz, $attempt]);
        }

        return view('lms.quizzes.take', ['course' => $course, 'quiz' => $quiz->load('questions'), 'attempt' => $attempt, 'deadline' => $attempt->deadline()]);
    }

    public function submit(Request $request, Course $course, Quiz $quiz, QuizAttempt $attempt): RedirectResponse
    {
        Gate::authorize('participate', $course);
        $this->ensureAttempt($course, $quiz, $attempt);
        abort_unless($attempt->student_id === $request->user()->id, 403);

        if ($attempt->isSubmitted()) {
            return redirect()->route('lms.quizzes.attempt', [$course, $quiz, $attempt]);
        }

        $request->validate(['answers' => ['array'], 'answers.*' => ['nullable', 'string', 'max:20000']]);

        // Past the time limit (plus a short grace): nothing sent now counts.
        $deadline = $attempt->deadline();
        $late = $deadline && now()->gt($deadline->addSeconds(Quiz::GRACE_SECONDS));

        $answers = [];
        if (! $late) {
            foreach ($quiz->questions as $question) {
                $value = $request->input('answers.'.$question->id);
                if (blank($value)) {
                    continue;
                }
                if ($question->isAutoGraded()) {
                    // Only a real option id is kept.
                    if (collect($question->options)->contains('id', $value)) {
                        $answers[(string) $question->id] = $value;
                    }
                } else {
                    $answers[(string) $question->id] = $question->char_limit ? Str::limit($value, $question->char_limit, '') : $value;
                }
            }
        }

        $attempt->forceFill(['answers' => $answers, 'submitted_at' => now()])->save();
        $attempt->recalculate();
        $quiz->syncGrade($attempt->student_id);

        return redirect()->route('lms.quizzes.attempt', [$course, $quiz, $attempt])
            ->with('success', $late ? __('Time ran out before you submitted, so your answers were not counted.') : __('Your quiz was submitted.'));
    }

    /** One attempt: the student's own result, or an instructor's review with marking. */
    public function attempt(Request $request, Course $course, Quiz $quiz, QuizAttempt $attempt): View
    {
        Gate::authorize('view', $course);
        $this->ensureAttempt($course, $quiz, $attempt);
        $canTeach = Gate::allows('teach', $course);
        abort_unless($canTeach || ($attempt->student_id === $request->user()->id && $attempt->isSubmitted()), 403);

        $released = GradeEntry::where('grade_item_id', $quiz->grade_item_id)->where('student_id', $attempt->student_id)->whereNotNull('released_at')->exists();

        return view('lms.quizzes.attempt', [
            'course' => $course, 'quiz' => $quiz->load('questions'), 'attempt' => $attempt->load('student'),
            'canTeach' => $canTeach,
            // Students can see their own results after submitting; instructors always can.
            'showScore' => $canTeach || $attempt->isSubmitted(),
            'released' => $released,
        ]);
    }

    // -- Results (instructors) --------------------------------------------

    public function results(Course $course, Quiz $quiz): View
    {
        Gate::authorize('teach', $course);
        $this->ensureIn($course, $quiz);
        $quiz->load('questions');

        $attempts = $quiz->attempts()->whereNotNull('submitted_at')->with('quiz.questions')->orderByDesc('score')->get()->groupBy('student_id');

        return view('lms.quizzes.results', [
            'course' => $course, 'quiz' => $quiz, 'canTeach' => true,
            'students' => $course->students()->orderByRaw('student_number is null')->orderBy('student_number')->orderBy('name')->get(),
            'attempts' => $attempts,
            'entries' => GradeEntry::where('grade_item_id', $quiz->grade_item_id)->get()->keyBy('student_id'),
        ]);
    }

    /** Points for written answers. */
    public function mark(Request $request, Course $course, Quiz $quiz, QuizAttempt $attempt): RedirectResponse
    {
        Gate::authorize('teach', $course);
        $this->ensureAttempt($course, $quiz, $attempt);
        abort_unless($attempt->isSubmitted(), 404);

        $request->validate(['points' => ['array'], 'points.*' => ['nullable', 'numeric', 'min:0', 'max:100']]);

        $manual = $attempt->manual_scores ?? [];
        foreach ($quiz->questions as $question) {
            $value = $request->input('points.'.$question->id);
            if (! $question->isAutoGraded() && $value !== null && $value !== '') {
                $manual[(string) $question->id] = min((float) $value, $question->points);
            }
        }

        $attempt->forceFill(['manual_scores' => $manual])->save();
        $attempt->recalculate();
        $quiz->syncGrade($attempt->student_id);

        return back()->with('success', __('Marks saved.'));
    }

    public function release(Course $course, Quiz $quiz): RedirectResponse
    {
        Gate::authorize('teach', $course);
        $this->ensureIn($course, $quiz);

        $pending = GradeEntry::where('grade_item_id', $quiz->grade_item_id)->whereNotNull('score')->whereNull('released_at');
        $students = (clone $pending)->pluck('student_id');
        $pending->update(['released_at' => now()]);
        \App\Support\Notify::userIds($students, 'grade', 'Your grade for :title is out.', ['title' => $quiz->title], route('lms.quiz', [$course, $quiz]));

        return back()->with('success', __('Quiz grades released to students.'));
    }

    // -- helpers ----------------------------------------------------------

    /** @return array<string, mixed> */
    private function quizData(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'available_at' => ['nullable', 'date'],
            'time_limit_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'max_attempts' => ['nullable', 'integer', 'min:1', 'max:20'],
            'due_at' => ['nullable', 'date', 'after_or_equal:available_at'],
        ]);
    }

    private function ensureIn(Course $course, Quiz $quiz): void
    {
        abort_unless($quiz->course_id === $course->id, 404);
    }

    private function ensureAttempt(Course $course, Quiz $quiz, QuizAttempt $attempt): void
    {
        $this->ensureIn($course, $quiz);
        abort_unless($attempt->quiz_id === $quiz->id, 404);
    }
}