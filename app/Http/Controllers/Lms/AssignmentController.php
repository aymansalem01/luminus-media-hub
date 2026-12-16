<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\Lms\Assignment;
use App\Models\Lms\Course;
use App\Models\Lms\GradeEntry;
use App\Models\Lms\Submission;
use App\Support\LmsViewMode;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Assignments, student submissions, and grading a submission.
 * A grade saved here is the student's entry in the course gradebook.
 */
class AssignmentController extends Controller
{
    private const FILE_RULES = ['nullable', 'file', 'max:51200', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,txt,zip,jpg,jpeg,png,webp,mp3,wav,mp4,mov'];
    private const SHEET_RULES = ['nullable', 'file', 'max:204800', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,txt,zip,jpg,jpeg,png,webp,gif,mp3,wav,m4a,mp4,mov,webm,ai'];

    // -- Across courses (sidebar) -----------------------------------------

    /** Student: every assignment in my courses. */
    public function mine(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->group() === 'school', 403);

        $assignments = Assignment::query()
            ->whereIn('course_id', Course::query()->visibleTo($user)->select('id'))
            ->where('status', 'published')
            ->with(['course', 'submissions' => fn ($q) => $q->where('student_id', $user->id)])
            ->orderByRaw('due_at is null')->orderBy('due_at')->get();

        return view('lms.assignments.mine', [
            'assignments' => $assignments,
            'entries' => GradeEntry::where('student_id', $user->id)->whereNotNull('released_at')
                ->whereIn('grade_item_id', $assignments->pluck('grade_item_id')->filter())->get()->keyBy('grade_item_id'),
        ]);
    }

    /** Instructor or admin: submissions waiting for a grade. */
    public function queue(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->group() === 'school' && LmsViewMode::role($user) !== 'student', 403);

        $submissions = Submission::query()
            ->whereHas('assignment', fn ($q) => $q->whereIn('course_id', Course::query()->visibleTo($user)->select('id')))
            ->with(['assignment.course', 'student'])
            ->latest('submitted_at')->limit(200)->get();

        $graded = GradeEntry::whereIn('grade_item_id', $submissions->pluck('assignment.grade_item_id')->filter()->unique())
            ->whereNotNull('score')->get()
            ->mapWithKeys(fn (GradeEntry $entry) => [$entry->grade_item_id.'-'.$entry->student_id => $entry]);

        return view('lms.assignments.queue', compact('submissions', 'graded'));
    }

    // -- Inside a course --------------------------------------------------

    public function index(Request $request, Course $course): View
    {
        Gate::authorize('view', $course);
        $canTeach = Gate::allows('teach', $course);
        $user = $request->user();

        $assignments = $course->assignments()
            ->when(! $canTeach, fn ($q) => $q->where('status', 'published'))
            ->withCount('submissions')
            ->with(['submissions' => fn ($q) => $q->where('student_id', $user->id)])
            ->get();

        return view('lms.assignments.index', [
            'course' => $course, 'canTeach' => $canTeach, 'assignments' => $assignments,
            'entries' => GradeEntry::where('student_id', $user->id)->whereNotNull('released_at')
                ->whereIn('grade_item_id', $assignments->pluck('grade_item_id')->filter())->get()->keyBy('grade_item_id'),
        ]);
    }

    public function create(Course $course): View
    {
        Gate::authorize('teach', $course);

        return view('lms.assignments.form', ['course' => $course, 'assignment' => null, 'rubrics' => $course->rubrics]);
    }

    public function store(Request $request, Course $course): RedirectResponse
    {
        Gate::authorize('teach', $course);

        $data = $this->data($request, $course);
        $assignment = $course->assignments()->create($data);
        $this->storeAttachment($request, $assignment);
        if ($assignment->status === 'published') {
            $this->announceAssignment($course, $assignment);
        }

        return redirect()->route('lms.assignments', $course)->with('success', __('Assignment created. Its grade item was added to the gradebook.'));
    }

    public function edit(Course $course, Assignment $assignment): View
    {
        Gate::authorize('teach', $course);
        $this->ensureIn($course, $assignment);

        return view('lms.assignments.form', ['course' => $course, 'assignment' => $assignment, 'rubrics' => $course->rubrics]);
    }

    public function update(Request $request, Course $course, Assignment $assignment): RedirectResponse
    {
        Gate::authorize('teach', $course);
        $this->ensureIn($course, $assignment);

        $wasPublished = $assignment->status === 'published';
        $assignment->update($this->data($request, $course));
        $this->storeAttachment($request, $assignment);
        if (! $wasPublished && $assignment->status === 'published') {
            $this->announceAssignment($course, $assignment);
        }

        return redirect()->route('lms.assignment', [$course, $assignment])->with('success', __('Assignment updated.'));
    }

    public function destroy(Course $course, Assignment $assignment): RedirectResponse
    {
        Gate::authorize('teach', $course);
        $this->ensureIn($course, $assignment);

        foreach ($assignment->submissions as $submission) {
            $this->deleteFile($submission);
        }
        $this->deleteAttachment($assignment);
        $assignment->delete();

        return redirect()->route('lms.assignments', $course)->with('success', __('Assignment deleted.'));
    }

    public function show(Request $request, Course $course, Assignment $assignment): View
    {
        Gate::authorize('view', $course);
        $this->ensureIn($course, $assignment);
        $canTeach = Gate::allows('teach', $course);
        abort_unless($canTeach || $assignment->status === 'published', 404);

        $assignment->load('rubric');
        $user = $request->user();

        if ($canTeach) {
            return view('lms.assignments.show', [
                'course' => $course, 'assignment' => $assignment, 'canTeach' => true,
                'students' => $course->students()->orderByRaw('student_number is null')->orderBy('student_number')->orderBy('name')->get(),
                'submissions' => $assignment->submissions()->get()->keyBy('student_id'),
                'entries' => GradeEntry::where('grade_item_id', $assignment->grade_item_id)->get()->keyBy('student_id'),
            ]);
        }

        $entry = GradeEntry::where('grade_item_id', $assignment->grade_item_id)->where('student_id', $user->id)->whereNotNull('released_at')->first();

        return view('lms.assignments.show', [
            'course' => $course, 'assignment' => $assignment, 'canTeach' => false,
            'submission' => $assignment->submissions()->where('student_id', $user->id)->first(),
            'entry' => $entry,
            'isPreview' => ! $course->hasStudent($user),
        ]);
    }

    /** Student hands in work. Can be replaced until a grade is released. */
    public function submit(Request $request, Course $course, Assignment $assignment): RedirectResponse
    {
        Gate::authorize('participate', $course);
        $this->ensureIn($course, $assignment);
        $user = $request->user();
        abort_unless($course->hasStudent($user) && $assignment->status === 'published', 403);

        $released = GradeEntry::where('grade_item_id', $assignment->grade_item_id)->where('student_id', $user->id)->whereNotNull('released_at')->exists();
        if ($released) {
            return back()->withErrors(['text' => __('This assignment has been graded and can no longer be changed.')]);
        }

        $data = $request->validate([
            'text' => ['nullable', 'string', 'max:100000'],
            'link_url' => ['nullable', 'url:https', 'max:500'],
            'file' => self::FILE_RULES,
        ]);

        $submission = Submission::firstOrNew(['assignment_id' => $assignment->id, 'student_id' => $user->id]);

        if (blank($data['text'] ?? null) && blank($data['link_url'] ?? null) && ! $request->file('file') && ! $submission->file_path) {
            return back()->withErrors(['text' => __('Add some text, a link or a file before submitting.')])->withInput();
        }

        $submission->fill(['text' => $data['text'] ?? null, 'link_url' => $data['link_url'] ?? null, 'submitted_at' => now()]);
        if ($file = $request->file('file')) {
            $this->deleteFile($submission);
            $submission->file_path = $file->store('lms/submissions', 'local');
            $submission->file_name = mb_substr($file->getClientOriginalName(), -200);
        }
        $submission->save();

        return back()->with('success', __('Your work was submitted.'));
    }

    /** The assignment sheet attached by the instructor. */
    public function attachment(Course $course, Assignment $assignment): StreamedResponse
    {
        Gate::authorize('view', $course);
        $this->ensureIn($course, $assignment);
        abort_unless($assignment->attachment_path && Storage::disk('local')->exists($assignment->attachment_path), 404);

        return Storage::disk('local')->download($assignment->attachment_path, $assignment->attachment_name ?? 'attachment');
    }

    /** The file of a submission: its owner, or the course's teachers. */
    public function file(Request $request, Course $course, Assignment $assignment, Submission $submission): StreamedResponse
    {
        Gate::authorize('view', $course);
        $this->ensureIn($course, $assignment);
        abort_unless($submission->assignment_id === $assignment->id, 404);
        abort_unless($submission->student_id === $request->user()->id || Gate::allows('teach', $course), 403);
        abort_unless($submission->file_path && Storage::disk('local')->exists($submission->file_path), 404);

        return Storage::disk('local')->download($submission->file_path, $submission->file_name);
    }

    // -- Grading one submission -------------------------------------------

    public function grade(Course $course, Assignment $assignment, Submission $submission): View
    {
        Gate::authorize('teach', $course);
        $this->ensureIn($course, $assignment);
        abort_unless($submission->assignment_id === $assignment->id, 404);

        return view('lms.assignments.grade', [
            'course' => $course, 'assignment' => $assignment->load('rubric'), 'submission' => $submission->load('student'),
            'entry' => GradeEntry::where('grade_item_id', $assignment->grade_item_id)->where('student_id', $submission->student_id)->first(),
        ]);
    }

    public function saveGrade(Request $request, Course $course, Assignment $assignment, Submission $submission): RedirectResponse
    {
        Gate::authorize('teach', $course);
        $this->ensureIn($course, $assignment);
        abort_unless($submission->assignment_id === $assignment->id && $assignment->grade_item_id, 404);

        $data = $request->validate([
            'score' => ['nullable', 'numeric', 'min:0', 'max:'.$assignment->max_score],
            'feedback' => ['nullable', 'string', 'max:10000'],
            'rubric' => ['nullable', 'array'],
            'action' => ['required', Rule::in(['save', 'release'])],
        ]);

        $rubric = $assignment->rubric;
        $selection = $rubric ? $rubric->cleanSelection($data['rubric'] ?? []) : [];
        $score = $data['score'] ?? null;

        // No score typed: take it from the rubric, scaled to the assignment's maximum.
        if ($score === null && $rubric && $selection && $rubric->maxPoints() > 0) {
            $score = round($rubric->pointsFor($selection) / $rubric->maxPoints() * $assignment->max_score, 2);
        }
        if ($score === null) {
            return back()->withErrors(['score' => __('Enter a score or pick the rubric levels.')])->withInput();
        }

        $entry = GradeEntry::firstOrNew(['grade_item_id' => $assignment->grade_item_id, 'student_id' => $submission->student_id]);
        $entry->fill([
            'score' => $score, 'feedback' => $data['feedback'] ?? null, 'rubric_selection' => $selection ?: null,
            'graded_by' => $request->user()->id, 'graded_at' => now(),
        ]);
        $newlyReleased = $data['action'] === 'release' && $entry->released_at === null;
        if ($data['action'] === 'release') {
            $entry->released_at = now();
        }
        $entry->save();
        if ($newlyReleased) {
            Notify::userIds([$submission->student_id], 'grade', 'Your grade for :title is out.', ['title' => $assignment->title], route('lms.assignment', [$course, $assignment]));
        }

        return redirect()->route('lms.assignment', [$course, $assignment])->with('success', $data['action'] === 'release'
            ? __('Grade saved and released to the student.')
            : __('Grade saved as a draft. The student cannot see it yet.'));
    }

    // -- helpers ----------------------------------------------------------

    private function announceAssignment(Course $course, Assignment $assignment): void
    {
        Notify::courseStudents($course, 'assignment', 'New assignment in :course: :title', ['title' => $assignment->title], route('lms.assignment', [$course, $assignment]));
    }

    /** @return array<string, mixed> */
    private function data(Request $request, Course $course): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'instructions' => ['nullable', 'string', 'max:20000'],
            'attachment' => self::SHEET_RULES,
            'due_at' => ['nullable', 'date'],
            'max_score' => ['required', 'numeric', 'min:1', 'max:1000'],
            'rubric_id' => ['nullable', 'integer', Rule::exists('lms_rubrics', 'id')->where('course_id', $course->id)],
            'status' => ['required', Rule::in(['draft', 'published'])],
        ]);
    }

    private function storeAttachment(Request $request, Assignment $assignment): void
    {
        if (! $request->hasFile('attachment')) {
            return;
        }
        $this->deleteAttachment($assignment);
        $file = $request->file('attachment');
        $assignment->forceFill([
            'attachment_path' => $file->store('lms/assignments', 'local'),
            'attachment_name' => mb_substr($file->getClientOriginalName(), -200),
        ])->save();
    }

    private function ensureIn(Course $course, Assignment $assignment): void
    {
        abort_unless($assignment->course_id === $course->id, 404);
    }

    private function deleteFile(Submission $submission): void
    {
        if ($submission->file_path) {
            Storage::disk('local')->delete($submission->file_path);
        }
    }

    private function deleteAttachment(Assignment $assignment): void
    {
        if ($assignment->attachment_path) {
            Storage::disk('local')->delete($assignment->attachment_path);
        }
    }
}