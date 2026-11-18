<?php

use App\Models\Lms\Course;
use App\Models\Lms\DiscussionTopic;
use App\Models\Lms\GradeEntry;
use App\Models\Lms\Submission;
use App\Models\User;
use Illuminate\Support\Facades\Notification as NotificationFacade;

beforeEach(function () {
    $this->lecturer = User::factory()->instructor()->create();
    $this->student = User::factory()->schoolStudent()->create(['name' => 'Sara Ahmad']);
    $this->other = User::factory()->schoolStudent()->create();
    $this->course = Course::create(['code' => 'F1', 'title_en' => 'Film Language', 'title_ar' => '', 'status' => 'published']);
    $this->course->instructors()->attach($this->lecturer);
    $this->course->enrol([$this->student->id]);
});

function texts(User $user): array
{
    return $user->fresh()->notifications->map(fn ($n) => __($n->data['text'], $n->data['params']))->all();
}

it('tells the course\'s students about a new assignment, once, and not anyone else', function () {
    $this->actingAs($this->lecturer);
    $this->post(route('lms.assignments.store', $this->course), ['title' => 'Draft one', 'instructions' => 'x', 'max_score' => 10, 'status' => 'draft']);
    expect(texts($this->student))->toBe([]);

    $this->post(route('lms.assignments.store', $this->course), ['title' => 'Short film', 'instructions' => 'x', 'max_score' => 10, 'status' => 'published']);
    expect(texts($this->student))->toBe(['New assignment in F1: Short film'])->and(texts($this->other))->toBe([]);

    // Publishing the draft later tells them then; editing a published one does not repeat it.
    $draft = $this->course->assignments()->where('title', 'Draft one')->first();
    $this->put(route('lms.assignments.update', [$this->course, $draft]), ['title' => 'Draft one', 'instructions' => 'x', 'max_score' => 10, 'status' => 'published']);
    $this->put(route('lms.assignments.update', [$this->course, $draft]), ['title' => 'Draft one!', 'instructions' => 'x', 'max_score' => 10, 'status' => 'published']);
    expect($this->student->fresh()->notifications)->toHaveCount(2);
});

it('tells a student when their grade is released, and only then', function () {
    $assignment = $this->course->assignments()->create(['title' => 'Short film', 'instructions' => 'x', 'max_score' => 10, 'status' => 'draft'])->fresh();
    $submission = Submission::create(['assignment_id' => $assignment->id, 'student_id' => $this->student->id, 'text' => 'mine', 'submitted_at' => now()]);
    $this->actingAs($this->lecturer);

    $this->post(route('lms.assignments.grade.save', [$this->course, $assignment, $submission]), ['score' => 8, 'action' => 'draft']);
    expect(texts($this->student))->toBe([]);
    $this->post(route('lms.assignments.grade.save', [$this->course, $assignment, $submission]), ['score' => 8, 'action' => 'release']);
    $this->post(route('lms.assignments.grade.save', [$this->course, $assignment, $submission]), ['score' => 9, 'action' => 'release']);
    expect(texts($this->student))->toBe(['Your grade for Short film is out.']);
});

it('tells students when the gradebook releases their grades', function () {
    $item = $this->course->gradeItems()->create(['name' => 'Final', 'max_score' => 100, 'weight_percent' => 100, 'linked_type' => 'manual', 'position' => 1]);
    GradeEntry::create(['grade_item_id' => $item->id, 'student_id' => $this->student->id, 'score' => 70]);

    $this->actingAs($this->lecturer)->post(route('lms.grading.scores', $this->course), ['scores' => [$item->id => [$this->student->id => 70]], 'action' => 'release']);
    expect(texts($this->student))->toBe(['New grades are out in F1.']);
});

it('tells the topic\'s author about replies, but not about their own', function () {
    $topic = DiscussionTopic::create(['course_id' => $this->course->id, 'title' => 'Lenses?', 'body' => 'Which one', 'author_id' => $this->student->id, 'last_activity_at' => now()]);

    $this->actingAs($this->student)->post(route('lms.discussions.reply', [$this->course, $topic]), ['body' => 'bump']);
    expect(texts($this->student))->toBe([]);

    $this->actingAs($this->lecturer)->post(route('lms.discussions.reply', [$this->course, $topic]), ['body' => '50mm']);
    expect(texts($this->student))->toBe([$this->lecturer->name.' replied to "Lenses?"']);
});

it('tells a course\'s students about its announcements', function () {
    $this->actingAs($this->lecturer)->post(route('lms.announcements.store'), ['title' => 'Room change', 'content' => 'Studio 2', 'priority' => 'info', 'course_id' => $this->course->id]);
    expect(texts($this->student))->toBe(['Announcement in F1: Room change'])->and(texts($this->other))->toBe([]);
});

it('puts ATHEER shares on the bell as well as in an email', function () {
    $project = App\Models\Atheer\Project::forceCreate(['id' => (string) Illuminate\Support\Str::uuid(), 'owner_id' => $this->other->id, 'title' => 'Short Film']);
    $this->actingAs($this->other)->post(route('atheer.invite', $project), ['email' => $this->student->email, 'role' => 'viewer'])->assertSessionHasNoErrors();
    expect(texts($this->student))->toBe([$this->other->name.' shared the ATHEER project "Short Film" with you.']);
});

it('lists, opens and clears notices, in both languages, safely', function () {
    $this->actingAs($this->lecturer)->post(route('lms.announcements.store'), ['title' => 'Room change', 'content' => 'Studio 2', 'priority' => 'info', 'course_id' => $this->course->id]);
    $notice = $this->student->fresh()->notifications->first();

    foreach (['ar', 'en'] as $locale) {
        $this->actingAs($this->student)->withSession(['locale' => $locale])->get(route('notifications.index'))->assertOk()->assertSee('Room change');
        $this->get(route('lms.home'))->assertOk()->assertSee(route('notifications.index'));
    }

    $this->get(route('notifications.open', $notice->id))->assertRedirect(route('lms.course', $this->course));
    expect($notice->fresh()->read_at)->not->toBeNull();

    // Someone else's notice cannot be opened.
    $this->actingAs($this->other)->get(route('notifications.open', $notice->id))->assertNotFound();

    // A stored link that points away from this site goes home instead.
    $evil = $this->student->notifications()->create(['id' => (string) Illuminate\Support\Str::uuid(), 'type' => 'x', 'data' => ['kind' => 'reply', 'text' => 'x', 'params' => [], 'path' => '//evil.example/steal']]);
    $this->actingAs($this->student)->get(route('notifications.open', $evil->id))->assertRedirect('/');

    $this->post(route('notifications.read-all'));
    expect($this->student->fresh()->unreadNotifications)->toHaveCount(0);
});
