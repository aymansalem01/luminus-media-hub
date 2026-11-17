<?php

use App\Models\Lms\Announcement;
use App\Models\Lms\Course;
use App\Models\Lms\DiscussionReply;
use App\Models\Lms\DiscussionTopic;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->instructor = User::factory()->instructor()->create();
    $this->student = User::factory()->schoolStudent()->create();
    $this->classmate = User::factory()->schoolStudent()->create();
    $this->outsider = User::factory()->schoolStudent()->create();
    $this->course = Course::create(['code' => 'D100', 'title_en' => 'Film', 'title_ar' => 'سينما', 'status' => 'published']);
    $this->course->instructors()->attach($this->instructor);
    $this->course->students()->attach([$this->student->id, $this->classmate->id]);
    $this->otherCourse = Course::create(['code' => 'D200', 'title_en' => 'Other', 'title_ar' => 'آخر', 'status' => 'published']);
    $this->otherCourse->students()->attach($this->outsider);
});

describe('discussions', function () {
    it('lets students start topics and reply, with the text kept safe', function () {
        $this->actingAs($this->student)->post(route('lms.discussions.store', $this->course), ['title' => 'Lens question', 'body' => '<script>alert(1)</script> Which lens?'])->assertRedirect();
        $topic = DiscussionTopic::firstOrFail();

        $this->actingAs($this->classmate)->post(route('lms.discussions.reply', [$this->course, $topic]), ['body' => 'Use a 35mm.'])->assertRedirect();
        expect($topic->replies()->count())->toBe(1)->and($topic->fresh()->last_activity_at)->not->toBeNull();

        $page = $this->get(route('lms.discussions.show', [$this->course, $topic]))->assertOk()->assertSee('Use a 35mm.')->getContent();
        expect($page)->not->toContain('<script>alert(1)</script>');
        $this->get(route('lms.discussions', $this->course))->assertOk()->assertSee('Lens question');
    });

    it('keeps people outside the course out', function () {
        $topic = DiscussionTopic::create(['course_id' => $this->course->id, 'author_id' => $this->student->id, 'title' => 'Private', 'body' => 'x']);

        $this->actingAs($this->outsider);
        $this->get(route('lms.discussions', $this->course))->assertForbidden();
        $this->get(route('lms.discussions.show', [$this->course, $topic]))->assertForbidden();
        $this->post(route('lms.discussions.reply', [$this->course, $topic]), ['body' => 'hi'])->assertForbidden();
        $this->post(route('lms.discussions.store', $this->course), ['title' => 'x', 'body' => 'x'])->assertForbidden();
        // A topic cannot be reached through another course's address.
        $this->get(route('lms.discussions.show', [$this->otherCourse, $topic]))->assertNotFound();
    });

    it('lets only teachers pin and lock, and blocks student replies on a locked topic', function () {
        $topic = DiscussionTopic::create(['course_id' => $this->course->id, 'author_id' => $this->student->id, 'title' => 'T', 'body' => 'x']);

        $this->actingAs($this->student)->post(route('lms.discussions.toggle', [$this->course, $topic]), ['field' => 'is_pinned'])->assertForbidden();

        $this->actingAs($this->instructor);
        $this->post(route('lms.discussions.toggle', [$this->course, $topic]), ['field' => 'is_pinned'])->assertRedirect();
        $this->post(route('lms.discussions.toggle', [$this->course, $topic]), ['field' => 'is_locked'])->assertRedirect();
        $this->post(route('lms.discussions.toggle', [$this->course, $topic]), ['field' => 'title'])->assertSessionHasErrors('field');
        expect($topic->fresh()->is_pinned)->toBeTrue()->and($topic->fresh()->is_locked)->toBeTrue();

        $this->actingAs($this->classmate)->post(route('lms.discussions.reply', [$this->course, $topic]), ['body' => 'late'])->assertForbidden();
        $this->actingAs($this->instructor)->post(route('lms.discussions.reply', [$this->course, $topic]), ['body' => 'closing note'])->assertRedirect();
        expect($topic->replies()->count())->toBe(1);
    });

    it('lets authors remove their own posts and teachers remove any', function () {
        $topic = DiscussionTopic::create(['course_id' => $this->course->id, 'author_id' => $this->student->id, 'title' => 'T', 'body' => 'x']);
        $mine = DiscussionReply::create(['topic_id' => $topic->id, 'author_id' => $this->classmate->id, 'body' => 'mine']);
        $theirs = DiscussionReply::create(['topic_id' => $topic->id, 'author_id' => $this->student->id, 'body' => 'theirs']);

        $this->actingAs($this->classmate);
        $this->delete(route('lms.discussions.replies.destroy', [$this->course, $topic, $theirs]))->assertForbidden();
        $this->delete(route('lms.discussions.destroy', [$this->course, $topic]))->assertForbidden();
        $this->delete(route('lms.discussions.replies.destroy', [$this->course, $topic, $mine]))->assertRedirect();

        $this->actingAs($this->instructor)->delete(route('lms.discussions.destroy', [$this->course, $topic]))->assertRedirect();
        expect(DiscussionTopic::count())->toBe(0)->and(DiscussionReply::count())->toBe(0);
    });
});

describe('announcements', function () {
    it('lets an instructor post to their course, and only admins post to the whole college', function () {
        $this->actingAs($this->instructor);
        $this->post(route('lms.announcements.store'), ['title' => 'Room change', 'content' => 'Studio B', 'priority' => 'important', 'course_id' => $this->course->id])->assertRedirect();
        $this->post(route('lms.announcements.store'), ['title' => 'All', 'content' => 'x', 'priority' => 'info', 'course_id' => ''])->assertForbidden();
        $this->post(route('lms.announcements.store'), ['title' => 'Other', 'content' => 'x', 'priority' => 'info', 'course_id' => $this->otherCourse->id])->assertForbidden();

        $this->actingAs($this->student)->post(route('lms.announcements.store'), ['title' => 'x', 'content' => 'x', 'priority' => 'info', 'course_id' => $this->course->id])->assertForbidden();

        $this->actingAs($this->admin)->post(route('lms.announcements.store'), ['title' => 'Holiday', 'content' => 'Closed Sunday', 'priority' => 'urgent', 'course_id' => ''])->assertRedirect();
        expect(Announcement::count())->toBe(2);
    });

    it('shows each person their courses\' and college-wide announcements, and lets them dismiss', function () {
        $college = Announcement::create(['title' => 'Holiday', 'content' => 'x', 'priority' => 'urgent', 'author_id' => $this->admin->id]);
        Announcement::create(['title' => 'Room change', 'content' => 'x', 'course_id' => $this->course->id, 'author_id' => $this->instructor->id]);
        Announcement::create(['title' => 'Other course news', 'content' => 'x', 'course_id' => $this->otherCourse->id, 'author_id' => $this->admin->id]);

        $this->actingAs($this->student)->get(route('lms.home'))->assertOk()->assertSee('Holiday')->assertSee('Room change')->assertDontSee('Other course news');
        $this->get(route('lms.course', $this->course))->assertOk()->assertSee('Room change');

        $this->post(route('lms.announcements.dismiss', $college))->assertRedirect();
        $this->get(route('lms.home'))->assertDontSee('Holiday');
        $this->actingAs($this->classmate)->get(route('lms.home'))->assertSee('Holiday');
    });

    it('lets only the author, the course teacher or an admin delete', function () {
        $news = Announcement::create(['title' => 'News', 'content' => 'x', 'course_id' => $this->course->id, 'author_id' => $this->instructor->id]);

        $this->actingAs($this->student)->delete(route('lms.announcements.destroy', $news))->assertForbidden();
        $this->actingAs(User::factory()->instructor()->create())->delete(route('lms.announcements.destroy', $news))->assertForbidden();
        $this->actingAs($this->instructor)->delete(route('lms.announcements.destroy', $news))->assertRedirect();
        expect(Announcement::count())->toBe(0);
    });
});

it('renders discussions and the noticeboard in both languages', function () {
    $topic = DiscussionTopic::create(['course_id' => $this->course->id, 'author_id' => $this->student->id, 'title' => 'T', 'body' => 'x']);
    DiscussionReply::create(['topic_id' => $topic->id, 'author_id' => $this->instructor->id, 'body' => 'y']);
    Announcement::create(['title' => 'A', 'content' => 'x', 'priority' => 'important', 'course_id' => $this->course->id, 'author_id' => $this->instructor->id]);

    foreach (['ar', 'en'] as $locale) {
        foreach ([$this->student, $this->instructor, $this->admin] as $user) {
            $this->actingAs($user)->withSession(['locale' => $locale]);
            $this->get(route('lms.home'))->assertOk();
            $this->get(route('lms.discussions', $this->course))->assertOk();
            $this->get(route('lms.discussions.show', [$this->course, $topic]))->assertOk();
        }
    }
});
