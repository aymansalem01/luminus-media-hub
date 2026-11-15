<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\Lms\Course;
use App\Models\Lms\Lesson;
use App\Models\Lms\Topic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Course content, Brightspace-style: a tree of lesson folders on one side and
 * the open item beside it. Instructors write pages, draw, upload files and add links.
 */
class ContentController extends Controller
{
    private const UPLOAD_RULES = ['file', 'max:204800', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,txt,zip,jpg,jpeg,png,webp,gif,mp3,wav,m4a,mp4,mov,webm'];

    /** A drawing arrives as a PNG data URL; this caps its size (about 6 MB). */
    private const MAX_DRAWING_CHARS = 8_000_000;

    public function index(Course $course): View
    {
        Gate::authorize('view', $course);

        return view('lms.content.index', $this->shared($course));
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

    // ── Lessons (folders) ────────────────────────────────────────────────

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

    // ── Topics ───────────────────────────────────────────────────────────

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

    // ── helpers ──────────────────────────────────────────────────────────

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
            $data = $request->validate(['body_ar' => ['nullable', 'string', 'max:100000'], 'body_en' => ['nullable', 'string', 'max:100000']]);
            $topic->fill($titles + $data + ['type' => 'page'])->save();

            return null;
        }

        if ($kind === 'link') {
            // https only, so a link can never be a script.
            $data = $request->validate(['url' => ['required', 'url:https', 'max:500'], 'body_ar' => ['nullable', 'string', 'max:5000'], 'body_en' => ['nullable', 'string', 'max:5000']]);
            $topic->fill($titles + ['video_url' => $data['url'], 'body_ar' => $data['body_ar'] ?? null, 'body_en' => $data['body_en'] ?? null]);
            $topic->type = $topic->embedUrl() || preg_match('~\.(mp4|webm|mov)(\?|$)~i', $data['url']) ? 'video' : 'link';
            $topic->save();

            return null;
        }

        if ($kind === 'upload') {
            $data = $request->validate([
                'file' => array_merge([$creating ? 'required' : 'nullable'], self::UPLOAD_RULES),
                'body_ar' => ['nullable', 'string', 'max:5000'], 'body_en' => ['nullable', 'string', 'max:5000'],
            ]);
            $topic->fill($titles + ['body_ar' => $data['body_ar'] ?? null, 'body_en' => $data['body_en'] ?? null]);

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

    /** One title is enough: the other language falls back to it. */
    private function titles(Request $request): array
    {
        $data = $request->validate([
            'title_ar' => ['nullable', 'required_without:title_en', 'string', 'max:255'],
            'title_en' => ['nullable', 'required_without:title_ar', 'string', 'max:255'],
        ]);

        return [
            'title_ar' => filled($data['title_ar'] ?? null) ? $data['title_ar'] : $data['title_en'],
            'title_en' => filled($data['title_en'] ?? null) ? $data['title_en'] : $data['title_ar'],
        ];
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
