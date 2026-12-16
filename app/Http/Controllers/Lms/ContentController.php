<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\Lms\Course;
use App\Models\Lms\Lesson;
use App\Models\Lms\Topic;
use App\Support\CourseDuplicator;
use App\Support\CoursePackage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Course content, Brightspace-style: a tree of lesson folders on one side and
 * the open item beside it. Instructors write pages, draw, upload files and add links.
 */
class ContentController extends Controller
{
    private const UPLOAD_RULES = ['file', 'max:204800', 'extensions:pdf,doc,docx,ppt,pptx,xls,xlsx,txt,zip,jpg,jpeg,png,webp,gif,mp3,wav,m4a,mp4,mov,webm,ai'];

    /** A drawing arrives as a PNG data URL; this caps its size (about 6 MB). */
    private const MAX_DRAWING_CHARS = 8_000_000;

    public function index(Course $course): View
    {
        Gate::authorize('view', $course);

        return view('lms.content.index', $this->shared($course));
    }

    /**
     * Course Admin: the course's instructors and administrators export,
     * import and copy its content here.
     */
    public function admin(Request $request, Course $course): View
    {
        Gate::authorize('teach', $course);

        return view('lms.course-admin', [
            'course' => $course,
            'canTeach' => true,
            // Other courses whose content this person may copy in.
            'copySources' => Course::query()->visibleTo($request->user())->whereKeyNot($course->id)->has('lessons')->orderBy('code')->get()
                ->filter(fn (Course $other) => Gate::allows('teach', $other))->values(),
        ]);
    }

    public function lesson(Course $course, Lesson $lesson): View
    {
        Gate::authorize('view', $course);
        $this->ensureLessonIn($course, $lesson);

        return view('lms.content.lesson', $this->shared($course, $lesson) + ['lesson' => $lesson->load('topics')]);
    }

    public function topic(Course $course, Topic $topic): View
    {
        Gate::authorize('view', $course);
        $this->ensureTopicIn($course, $topic);

        $siblings = $topic->lesson->topics;
        $index = $siblings->search(fn (Topic $item) => $item->is($topic));

        return view('lms.content.topic', $this->shared($course, $topic->lesson, $topic) + [
            'topic' => $topic,
            'previous' => $index > 0 ? $siblings[$index - 1] : null,
            'next' => $siblings[$index + 1] ?? null,
        ]);
    }

    /**
     * The topic's file. Safe media types open inside the page; "download"
     * (or any other type) is sent as a download. Supports seeking in video.
     */
    public function file(Request $request, Course $course, Topic $topic): Response
    {
        Gate::authorize('view', $course);
        $this->ensureTopicIn($course, $topic);
        abort_unless($topic->file_path && Storage::disk('local')->exists($topic->file_path), 404);

        $path = Storage::disk('local')->path($topic->file_path);

        if ($topic->canShowInline() && ! $request->boolean('download')) {
            return response()->file($path, ['Content-Type' => $topic->file_mime, 'Content-Disposition' => 'inline', 'Cache-Control' => 'private, max-age=3600']);
        }

        return response()->download($path, $topic->file_name ?? 'file');
    }

    // -- Package: export, import, copy (Brightspace-style) ----------------

    /** Download every lesson, with its pages and files, as one zip. */
    public function export(Course $course, CoursePackage $package): Response
    {
        Gate::authorize('teach', $course);

        return response()->download($package->export($course), Str::slug($course->code.'-'.$course->title_en).'-content.zip', ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend(true);
    }

    /** Add the lessons of a zip package (ours or a Brightspace export) to this course. */
    public function import(Request $request, Course $course, CoursePackage $package): RedirectResponse
    {
        Gate::authorize('teach', $course);

        $request->validate(['package' => ['required', 'file', 'max:1048576', 'mimes:zip']]);

        try {
            $report = $package->import($course, $request->file('package')->getRealPath());
        } catch (RuntimeException $error) {
            return back()->withErrors(['package' => $error->getMessage()]);
        }

        return back()->with('success', __('Imported :lessons lessons and :topics items.', ['lessons' => $report['lessons'], 'topics' => $report['topics']]))
            ->with('skipped', array_slice($report['skipped'], 0, 30));
    }

    /** Copy every lesson from another course the person teaches. */
    public function copy(Request $request, Course $course, CoursePackage $package): RedirectResponse
    {
        Gate::authorize('teach', $course);

        $data = $request->validate(['from' => ['required', 'integer', Rule::exists('lms_courses', 'id')]]);
        $from = Course::findOrFail($data['from']);
        // Only content the person is allowed to manage can be copied.
        Gate::authorize('teach', $from);
        abort_if($from->is($course), 422);

        $report = $package->copy($from, $course);

        return back()->with('success', __('Copied :lessons lessons and :topics items.', ['lessons' => $report['lessons'], 'topics' => $report['topics']]));
    }

    /**
     * A new course for a new intake, copied from this one. The copy starts
     * as a draft with the same instructors and no students.
     */
    public function duplicate(Request $request, Course $course, CourseDuplicator $duplicator): RedirectResponse
    {
        Gate::authorize('teach', $course);

        $data = $request->validate([
            'intake_id' => ['required', 'integer', Rule::exists('lms_intakes', 'id')],
            'semester_id' => ['nullable', 'integer', Rule::exists('lms_semesters', 'id')],
            'code' => ['nullable', 'string', 'max:32', 'regex:/^[A-Za-z0-9][A-Za-z0-9._-]+$/'],
            'title_ar' => ['nullable', 'required_without:title_en', 'string', 'max:255'],
            'title_en' => ['nullable', 'required_without:title_ar', 'string', 'max:255'],
            'parts' => ['array'],
            'parts.*' => [Rule::in(CourseDuplicator::PARTS)],
        ]);
        $intake = \App\Models\Lms\Intake::findOrFail($data['intake_id']);
        $subjectCode = $course->subject?->code ?? $course->code;
        // The college's naming: intake code + subject code, e.g. F1026-610111401.
        $data['code'] = Str::upper($data['code'] ?? '') ?: Str::limit($intake->code.'-'.$subjectCode, 32, '');
        $data['intake'] = $intake->code;
        $data['title_ar'] ??= '';
        $data['title_en'] ??= '';
        if (\App\Models\Lms\Course::where('code', $data['code'])->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['code' => __('The subject code :code is already used by another course.', ['code' => $data['code']])]);
        }

        $copy = $duplicator->duplicate($course, $data, $data['parts'] ?? []);

        return redirect()->route('lms.course', $copy)
            ->with('success', __('The course was copied for :intake. It is a draft: review it, then publish it.', ['intake' => $copy->intake]));
    }

    // -- Lessons (folders) ------------------------------------------------

    public function storeLesson(Request $request, Course $course): RedirectResponse
    {
        Gate::authorize('teach', $course);

        $lesson = $course->lessons()->create($this->titles($request) + ['position' => (int) $course->lessons()->max('position') + 1]);

        return redirect()->route('lms.lesson', [$course, $lesson])->with('success', __('Lesson added.'));
    }

    public function updateLesson(Request $request, Course $course, Lesson $lesson): RedirectResponse
    {
        Gate::authorize('teach', $course);
        $this->ensureLessonIn($course, $lesson);

        $lesson->update($this->titles($request));

        return back()->with('success', __('Lesson updated.'));
    }

    public function moveLesson(Request $request, Course $course, Lesson $lesson): RedirectResponse
    {
        Gate::authorize('teach', $course);
        $this->ensureLessonIn($course, $lesson);

        $this->swap($course->lessons()->get(), $lesson, $request->input('direction') === 'up' ? -1 : 1);

        return back();
    }

    public function destroyLesson(Course $course, Lesson $lesson): RedirectResponse
    {
        Gate::authorize('teach', $course);
        $this->ensureLessonIn($course, $lesson);

        foreach ($lesson->topics as $topic) {
            $this->deleteFile($topic);
        }
        $lesson->delete();

        return redirect()->route('lms.course.content', $course)->with('success', __('Lesson deleted.'));
    }

    // -- Topics -----------------------------------------------------------

    public function createTopic(Request $request, Course $course, Lesson $lesson): View
    {
        Gate::authorize('teach', $course);
        $this->ensureLessonIn($course, $lesson);

        $kind = in_array($request->query('kind'), ['page', 'upload', 'link', 'drawing'], true) ? $request->query('kind') : 'page';

        return view('lms.content.topic-form', $this->shared($course, $lesson) + ['lesson' => $lesson, 'topic' => null, 'kind' => $kind]);
    }

    public function storeTopic(Request $request, Course $course, Lesson $lesson): RedirectResponse
    {
        Gate::authorize('teach', $course);
        $this->ensureLessonIn($course, $lesson);

        $kind = (string) $request->input('kind');
        abort_unless(in_array($kind, ['page', 'upload', 'link', 'drawing'], true), 422);

        $topic = new Topic(['lesson_id' => $lesson->id, 'position' => (int) $lesson->topics()->max('position') + 1]);
        $error = $this->fill($request, $topic, $kind, creating: true);
        if ($error) {
            return back()->withErrors($error)->withInput($request->except('drawing'));
        }

        return redirect()->route('lms.topic', [$course, $topic])->with('success', __('Topic added.'));
    }

    public function editTopic(Course $course, Topic $topic): View
    {
        Gate::authorize('teach', $course);
        $this->ensureTopicIn($course, $topic);

        return view('lms.content.topic-form', $this->shared($course, $topic->lesson, $topic) + [
            'lesson' => $topic->lesson, 'topic' => $topic, 'kind' => $this->kindOf($topic),
        ]);
    }

    public function updateTopic(Request $request, Course $course, Topic $topic): RedirectResponse
    {
        Gate::authorize('teach', $course);
        $this->ensureTopicIn($course, $topic);

        $error = $this->fill($request, $topic, $this->kindOf($topic), creating: false);
        if ($error) {
            return back()->withErrors($error)->withInput($request->except('drawing'));
        }

        return redirect()->route('lms.topic', [$course, $topic])->with('success', __('Topic updated.'));
    }

    public function moveTopic(Request $request, Course $course, Topic $topic): RedirectResponse
    {
        Gate::authorize('teach', $course);
        $this->ensureTopicIn($course, $topic);

        $this->swap($topic->lesson->topics()->get(), $topic, $request->input('direction') === 'up' ? -1 : 1);

        return back();
    }

    public function destroyTopic(Course $course, Topic $topic): RedirectResponse
    {
        Gate::authorize('teach', $course);
        $this->ensureTopicIn($course, $topic);

        $lesson = $topic->lesson;
        $this->deleteFile($topic);
        $topic->delete();

        return redirect()->route('lms.lesson', [$course, $lesson])->with('success', __('Topic deleted.'));
    }

    // -- helpers ----------------------------------------------------------

    /**
     * What every content page needs: the tree and what is open in it.
     *
     * @return array<string, mixed>
     */
    private function shared(Course $course, ?Lesson $activeLesson = null, ?Topic $activeTopic = null): array
    {
        return [
            'course' => $course->load('lessons.topics'),
            'canTeach' => Gate::allows('teach', $course),
            'activeLesson' => $activeLesson,
            'activeTopic' => $activeTopic,
        ];
    }

    /**
     * Validate and save a topic of one kind. Returns field errors, or null when saved.
     *
     * @return array<string, string>|null
     */
    private function fill(Request $request, Topic $topic, string $kind, bool $creating): ?array
    {
        $titles = $this->titles($request);

        if ($kind === 'page') {
            $topic->fill($titles + $this->body($request, 100000) + ['type' => 'page'])->save();

            return null;
        }

        if ($kind === 'link') {
            // https only, so a link can never be a script.
            $data = $request->validate(['url' => ['required', 'url:https', 'max:500']]);
            $topic->fill($titles + $this->body($request, 5000) + ['video_url' => $data['url']]);
            $topic->type = $topic->embedUrl() || preg_match('~\.(mp4|webm|mov)(\?|$)~i', $data['url']) ? 'video' : 'link';
            $topic->save();

            return null;
        }

        if ($kind === 'upload') {
            $request->validate(['file' => array_merge([$creating ? 'required' : 'nullable'], self::UPLOAD_RULES)]);
            $topic->fill($titles + $this->body($request, 5000));

            if ($file = $request->file('file')) {
                $this->deleteFile($topic);
                // The type is read from the file's real contents, not from what the browser claims.
                $mime = (string) $file->getMimeType();
                $topic->fill([
                    'file_path' => $file->store('lms/topics', 'local'),
                    'file_name' => mb_substr($file->getClientOriginalName(), -200),
                    'file_mime' => $mime,
                    'type' => Topic::typeForMime($mime),
                ]);
            }
            $topic->save();

            return null;
        }

        // Drawing: a PNG made on the canvas.
        $request->validate(['drawing' => [$creating ? 'required' : 'nullable', 'string', 'max:'.self::MAX_DRAWING_CHARS]]);
        $topic->fill($titles + ['type' => 'drawing']);

        if (filled($request->input('drawing'))) {
            $png = $this->decodePng((string) $request->input('drawing'));
            if ($png === null) {
                return ['drawing' => __('The drawing could not be saved. Please try again.')];
            }
            $this->deleteFile($topic);
            $path = 'lms/topics/'.Str::random(40).'.png';
            Storage::disk('local')->put($path, $png);
            $topic->fill(['file_path' => $path, 'file_name' => 'drawing.png', 'file_mime' => 'image/png']);
        }
        $topic->save();

        return null;
    }

    /** Accept only a real PNG image, whatever the browser sent. */
    private function decodePng(string $dataUrl): ?string
    {
        if (! str_starts_with($dataUrl, 'data:image/png;base64,')) {
            return null;
        }
        $binary = base64_decode(substr($dataUrl, 22), true);
        if ($binary === false || ! str_starts_with($binary, "\x89PNG\r\n\x1a\n")) {
            return null;
        }
        $size = @getimagesizefromstring($binary);
        if (! $size || $size[2] !== IMAGETYPE_PNG || $size[0] > 4000 || $size[1] > 4000) {
            return null;
        }

        return $binary;
    }

    /**
     * Lesson content has one title, written in whatever language the instructor
     * teaches in. It is stored in both language columns.
     *
     * @return array{title_ar: string, title_en: string}
     */
    private function titles(Request $request): array
    {
        $title = $request->validate(['title' => ['required', 'string', 'max:255']])['title'];

        return ['title_ar' => $title, 'title_en' => $title];
    }

    /**
     * The single text box, stored the same way.
     *
     * @return array{body_ar: string|null, body_en: string|null}
     */
    private function body(Request $request, int $max): array
    {
        $body = $request->validate(['body' => ['nullable', 'string', 'max:'.$max]])['body'] ?? null;

        return ['body_ar' => $body, 'body_en' => $body];
    }

    private function kindOf(Topic $topic): string
    {
        return match ($topic->type) {
            'page' => 'page',
            'drawing' => 'drawing',
            'link' => 'link',
            default => $topic->file_path ? 'upload' : 'link',
        };
    }

    /** Swap an item's position with its neighbour. */
    private function swap($items, $item, int $step): void
    {
        $items = $items->values();
        $index = $items->search(fn ($other) => $other->is($item));
        $neighbour = $items[$index + $step] ?? null;
        if ($index === false || ! $neighbour) {
            return;
        }
        // Renumber everything so positions are always distinct.
        $items[$index + $step] = $item;
        $items[$index] = $neighbour;
        foreach ($items as $position => $entry) {
            $entry->update(['position' => $position + 1]);
        }
    }

    private function deleteFile(Topic $topic): void
    {
        if ($topic->file_path) {
            Storage::disk('local')->delete($topic->file_path);
        }
    }

    private function ensureLessonIn(Course $course, Lesson $lesson): void
    {
        abort_unless($lesson->course_id === $course->id, 404);
    }

    private function ensureTopicIn(Course $course, Topic $topic): void
    {
        abort_unless($topic->lesson()->where('course_id', $course->id)->exists(), 404);
    }
}