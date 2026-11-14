<?php

namespace App\Http\Controllers\Academy;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Module;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Modules and lessons inside a course.
 */
class ContentController extends Controller
{
    /**
     * Most extra links a single lesson can carry.
     */
    private const MAX_LINKS = 10;

    /**
     * Attachment rules, shared by lesson create and update.
     *
     * @var array<int, string>
     */
    private const ATTACHMENT_RULES = [
        'nullable', 'file', 'max:20480',
        'mimes:pdf,txt,doc,docx,ppt,pptx,jpg,jpeg,png,mp3,mp4',
    ];

    public function index(Course $course): View
    {
        $this->authorize('manageContent', $course);

        $course->load('modules.lessons');

        return view('academy.manage.content', ['course' => $course]);
    }

    public function storeModule(Request $request, Course $course): RedirectResponse
    {
        $this->authorize('manageContent', $course);

        $data = $request->validate([
            'title_ar' => ['required', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
        ]);

        $course->modules()->create($data + [
            'position' => (int) $course->modules()->max('position') + 1,
        ]);

        return back()->with('success', __('Module added.'));
    }

    public function updateModule(Request $request, Course $course, Module $module): RedirectResponse
    {
        $this->authorize('manageContent', $course);
        $this->assertModuleBelongsToCourse($course, $module);

        $data = $request->validate([
            'title_ar' => ['required', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
        ]);

        $module->update($data);

        return redirect()
            ->route('academy.manage.content', $course)
            ->with('success', __('Module updated.'));
    }

    public function moveModule(Request $request, Course $course, Module $module): RedirectResponse
    {
        $this->authorize('manageContent', $course);
        $this->assertModuleBelongsToCourse($course, $module);

        $direction = $request->validate([
            'direction' => ['required', 'in:up,down'],
        ])['direction'];

        DB::transaction(function () use ($course, $module, $direction) {
            $ids = $course->modules()->lockForUpdate()->pluck('id')->all();
            $index = array_search($module->id, $ids, true);

            if ($index === false) {
                return;
            }

            $target = $direction === 'up' ? $index - 1 : $index + 1;

            if ($target < 0 || $target >= count($ids)) {
                return;
            }

            [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];

            foreach ($ids as $position => $id) {
                Module::whereKey($id)->update(['position' => $position + 1]);
            }
        });

        return redirect()
            ->route('academy.manage.content', $course)
            ->with('success', __('Module order updated.'));
    }

    public function destroyModule(Course $course, Module $module): RedirectResponse
    {
        $this->authorize('manageContent', $course);
        $this->assertModuleBelongsToCourse($course, $module);

        if ($module->lessons()->exists()) {
            return redirect()
                ->route('academy.manage.content', $course)
                ->with('error', __('Remove the module\'s lessons before deleting it.'));
        }

        $module->delete();

        return redirect()
            ->route('academy.manage.content', $course)
            ->with('success', __('Module deleted.'));
    }

    public function storeLesson(Request $request, Course $course, Module $module): RedirectResponse
    {
        $this->authorize('manageContent', $course);
        $this->assertModuleBelongsToCourse($course, $module);

        [$data, $links] = $this->validateLesson($request);
        $file = $request->file('attachment');

        $lesson = $module->lessons()->create($data + [
            'type' => $file ? Lesson::TYPE_FILE : Lesson::TYPE_TEXT,
            'file_path' => $file ? $this->storeAttachment($request) : null,
            'file_original_name' => $file?->getClientOriginalName(),
            'position' => (int) $module->lessons()->max('position') + 1,
        ]);

        $this->syncLinks($lesson, $links);

        return back()->with('success', __('Lesson added.'));
    }

    public function editLesson(Course $course, Lesson $lesson): View
    {
        $this->authorize('manageContent', $course);
        $this->assertLessonBelongsToCourse($course, $lesson);

        return view('academy.manage.lesson-edit', [
            'course' => $course,
            'lesson' => $lesson->load('links'),
        ]);
    }

    public function updateLesson(Request $request, Course $course, Lesson $lesson): RedirectResponse
    {
        $this->authorize('manageContent', $course);
        $this->assertLessonBelongsToCourse($course, $lesson);

        [$data, $links] = $this->validateLesson($request);

        if ($request->hasFile('attachment')) {
            $previousPath = $lesson->file_path;

            $lesson->update($data + [
                'type' => Lesson::TYPE_FILE,
                'file_path' => $this->storeAttachment($request),
                'file_original_name' => $request->file('attachment')->getClientOriginalName(),
            ]);

            if ($previousPath) {
                Storage::disk('local')->delete($previousPath);
            }
        } else {
            $lesson->update($data);
        }

        $this->syncLinks($lesson, $links);

        return redirect()
            ->route('academy.manage.content', $course)
            ->with('success', __('Lesson updated.'));
    }

    public function downloadLesson(Course $course, Lesson $lesson)
    {
        $this->authorize('manageContent', $course);
        $this->assertLessonBelongsToCourse($course, $lesson);

        abort_unless($lesson->hasAttachment(), 404);
        abort_unless(Storage::disk('local')->exists($lesson->file_path), 404);

        return Storage::disk('local')->download($lesson->file_path, $lesson->downloadName());
    }

    /**
     * Validate the lesson form.
     *
     * @return array{0: array<string, mixed>, 1: array<int, array{label: string, url: string}>}
     */
    private function validateLesson(Request $request): array
    {
        $data = $request->validate([
            'title_ar' => ['required', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'content_ar' => ['nullable', 'string', 'max:50000'],
            'content_en' => ['nullable', 'string', 'max:50000'],
            'attachment' => self::ATTACHMENT_RULES,
            'session_starts_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'session_duration_minutes' => ['nullable', 'integer', 'min:5', 'max:600'],
            'meeting_url' => ['nullable', 'url:https', 'max:2048'],
            'links' => ['nullable', 'array', 'max:'.self::MAX_LINKS],
            'links.*.label' => ['nullable', 'string', 'max:120', 'required_with:links.*.url'],
            'links.*.url' => ['nullable', 'url:https', 'max:2048', 'required_with:links.*.label'],
        ]);

        $links = collect($data['links'] ?? [])
            ->filter(fn (array $link) => filled($link['url'] ?? null))
            ->map(fn (array $link) => ['label' => trim((string) $link['label']), 'url' => trim((string) $link['url'])])
            ->values()
            ->all();

        unset($data['attachment'], $data['links']);

        // The form is filled in the school's local time; store UTC.
        $data['session_starts_at'] = filled($data['session_starts_at'] ?? null)
            ? Carbon::createFromFormat('Y-m-d\TH:i', $data['session_starts_at'], config('academy.timezone'))->utc()
            : null;

        $data['session_duration_minutes'] = $data['session_starts_at'] ? ($data['session_duration_minutes'] ?? 60) : null;

        return [$data, $links];
    }

    /**
     * Replace a lesson's links with the submitted list, in order.
     *
     * @param  array<int, array{label: string, url: string}>  $links
     */
    private function syncLinks(Lesson $lesson, array $links): void
    {
        DB::transaction(function () use ($lesson, $links) {
            $lesson->links()->delete();

            foreach ($links as $position => $link) {
                $lesson->links()->create($link + ['position' => $position + 1]);
            }
        });
    }

    /**
     * Store the upload under a generated name on the private disk.
     */
    private function storeAttachment(Request $request): string
    {
        return $request->file('attachment')->store('academy/lesson-files', 'local');
    }

    private function assertModuleBelongsToCourse(Course $course, Module $module): void
    {
        abort_unless($module->course_id === $course->id, 404);
    }

    private function assertLessonBelongsToCourse(Course $course, Lesson $lesson): void
    {
        abort_unless($lesson->module !== null && $lesson->module->course_id === $course->id, 404);
    }
}
