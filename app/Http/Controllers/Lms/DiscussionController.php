<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\Lms\Announcement;
use App\Models\Lms\Course;
use App\Models\Lms\DiscussionReply;
use App\Models\Lms\DiscussionTopic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Course discussions (as in the old LMS: anyone in the course starts a topic
 * and replies; teachers pin, lock and remove) and the announcements noticeboard.
 */
class DiscussionController extends Controller
{
    // -- Discussions ------------------------------------------------------

    public function index(Course $course): View
    {
        Gate::authorize('view', $course);

        $topics = $course->hasMany(DiscussionTopic::class)
            ->with('author')->withCount('replies')
            ->orderByDesc('is_pinned')->orderByDesc('last_activity_at')->orderByDesc('id')
            ->get();

        return view('lms.discussions.index', [
            'course' => $course, 'canTeach' => Gate::allows('teach', $course),
            'pinned' => $topics->where('is_pinned', true), 'regular' => $topics->where('is_pinned', false),
        ]);
    }

    public function store(Request $request, Course $course): RedirectResponse
    {
        Gate::authorize('participate', $course);

        $data = $request->validate(['title' => ['required', 'string', 'max:255'], 'body' => ['required', 'string', 'max:20000']]);
        $topic = DiscussionTopic::create($data + ['course_id' => $course->id, 'author_id' => $request->user()->id, 'last_activity_at' => now()]);

        return redirect()->route('lms.discussions.show', [$course, $topic]);
    }

    public function show(Course $course, DiscussionTopic $topic): View
    {
        Gate::authorize('view', $course);
        $this->ensureIn($course, $topic);

        $replies = $topic->replies()->with(['author', 'parent.author'])->orderBy('id')->get();
        $topLevel = $replies->whereNull('parent_id')->values();
        $children = $replies->whereNotNull('parent_id')->groupBy('parent_id');

        return view('lms.discussions.show', [
            'course' => $course, 'canTeach' => Gate::allows('teach', $course),
            'topic' => $topic->load('author'),
            'replies' => $topLevel,
            'children' => $children,
        ]);
    }

    public function reply(Request $request, Course $course, DiscussionTopic $topic): RedirectResponse
    {
        Gate::authorize('participate', $course);
        $this->ensureIn($course, $topic);
        // A locked topic takes no more replies, except from the course's teachers.
        abort_if($topic->is_locked && Gate::denies('teach', $course), 403);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:20000'],
            'parent_id' => ['nullable', 'integer', Rule::exists('lms_discussion_replies', 'id')->where('topic_id', $topic->id)],
        ]);

        DB::transaction(function () use ($topic, $data, $request) {
            $topic->replies()->create([
                'body' => $data['body'],
                'author_id' => $request->user()->id,
                'parent_id' => $data['parent_id'] ?? null,
            ]);
            $topic->forceFill(['last_activity_at' => now()])->save();
        });

        // Tell whoever started the topic, if it wasn't them replying and they still have the course.
        $author = $topic->author;
        if ($author && Gate::forUser($author)->allows('view', $course)) {
            \App\Support\Notify::users($author, 'reply', ':name replied to ":title"', ['name' => $request->user()->name, 'title' => $topic->title],
                route('lms.discussions.show', [$course, $topic]).'#latest', except: $request->user());
        }

        // Also notify the parent reply author when replying directly to them.
        $parentId = $data['parent_id'] ?? null;
        if ($parentId) {
            $parent = DiscussionReply::find($parentId);
            $parentAuthor = $parent?->author;
            if ($parentAuthor && $parentAuthor->id !== $topic->author_id && Gate::forUser($parentAuthor)->allows('view', $course)) {
                \App\Support\Notify::users($parentAuthor, 'reply', ':name replied to your comment on ":title"', ['name' => $request->user()->name, 'title' => $topic->title],
                    route('lms.discussions.show', [$course, $topic]).'#reply-'.$parentId, except: $request->user());
            }
        }

        return redirect()->to(route('lms.discussions.show', [$course, $topic]).'#latest');
    }

    /** Pin or lock: the course's teachers only. */
    public function toggle(Request $request, Course $course, DiscussionTopic $topic): RedirectResponse
    {
        Gate::authorize('teach', $course);
        $this->ensureIn($course, $topic);

        $field = $request->validate(['field' => ['required', Rule::in(['is_pinned', 'is_locked'])]])['field'];
        $topic->forceFill([$field => ! $topic->{$field}])->save();

        return back();
    }

    /** The author or the course's teachers may remove a topic. */
    public function destroy(Request $request, Course $course, DiscussionTopic $topic): RedirectResponse
    {
        Gate::authorize('view', $course);
        $this->ensureIn($course, $topic);
        abort_unless($topic->author_id === $request->user()->id || Gate::allows('teach', $course), 403);

        $topic->delete();

        return redirect()->route('lms.discussions', $course)->with('success', __('Topic removed.'));
    }

    public function destroyReply(Request $request, Course $course, DiscussionTopic $topic, DiscussionReply $reply): RedirectResponse
    {
        Gate::authorize('view', $course);
        $this->ensureIn($course, $topic);
        abort_unless($reply->topic_id === $topic->id, 404);
        abort_unless($reply->author_id === $request->user()->id || Gate::allows('teach', $course), 403);

        $reply->delete();

        return back()->with('success', __('Reply removed.'));
    }

    // -- Announcements ----------------------------------------------------

    /**
     * Staff post to a course they teach; only admins post to the whole college.
     */
    public function announce(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:10000'],
            'priority' => ['required', Rule::in(Announcement::PRIORITIES)],
            'course_id' => ['nullable', 'integer', Rule::exists('lms_courses', 'id')],
        ]);

        if (filled($data['course_id'] ?? null)) {
            Gate::authorize('teach', Course::findOrFail($data['course_id']));
        } else {
            Gate::authorize('administer', Course::class);
        }

        Announcement::create($data + ['author_id' => $request->user()->id]);

        // A course announcement reaches its students' bells; college-wide ones stay on the noticeboard.
        if (filled($data['course_id'] ?? null)) {
            $course = Course::findOrFail($data['course_id']);
            \App\Support\Notify::courseStudents($course, 'announcement', 'Announcement in :course: :title', ['title' => $data['title']], route('lms.course', $course));
        }

        return back()->with('success', __('Announcement posted.'));
    }

    public function dismiss(Request $request, Announcement $announcement): RedirectResponse
    {
        DB::table('lms_announcement_dismissals')->insertOrIgnore([
            'announcement_id' => $announcement->id, 'user_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return back();
    }

    /** The author, a teacher of the course, or an admin may delete an announcement. */
    public function destroyAnnouncement(Request $request, Announcement $announcement): RedirectResponse
    {
        $allowed = $announcement->author_id === $request->user()->id
            || ($announcement->course && Gate::allows('teach', $announcement->course))
            || Gate::allows('administer', Course::class);
        abort_unless($allowed, 403);

        $announcement->delete();

        return back()->with('success', __('Announcement deleted.'));
    }

    private function ensureIn(Course $course, DiscussionTopic $topic): void
    {
        abort_unless($topic->course_id === $course->id, 404);
    }
}