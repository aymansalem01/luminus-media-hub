<?php

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Module;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Role::flushCache();
    $this->seed(RoleSeeder::class);
});

/**
 * @param  array<string, mixed>  $attributes
 */
function makeCourse(array $attributes = []): Course
{
    return Course::create($attributes + [
        'slug' => Course::generateSlug('Intro to Editing'),
        'title_ar' => 'مقدمة في المونتاج',
        'title_en' => 'Intro to Editing',
        'category' => 'filmmaking',
        'format' => 'recorded',
        'price_cents' => 0,
        'currency' => 'USD',
        'status' => Course::STATUS_PUBLISHED,
    ]);
}

function makeLesson(Course $course, array $attributes = []): Lesson
{
    $module = Module::create(['course_id' => $course->id, 'title_ar' => 'الوحدة الأولى', 'position' => 1]);

    return Lesson::create($attributes + [
        'module_id' => $module->id,
        'title_ar' => 'الدرس الأول',
        'type' => Lesson::TYPE_TEXT,
        'position' => 1,
    ]);
}

function coursePayload(array $overrides = []): array
{
    return $overrides + [
        'title_ar' => 'دورة جديدة',
        'title_en' => 'New Course',
        'category' => 'design',
        'format' => 'live',
        'price' => '49.50',
        'status' => Course::STATUS_DRAFT,
    ];
}

describe('registration', function () {
    test('new accounts register as students and cannot choose their role', function () {
        $this->post(route('register.store'), [
            'name' => 'New Person',
            'email' => 'new@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role_id' => Role::idFor(Role::ADMIN),
        ]);

        $user = User::where('email', 'new@example.com')->firstOrFail();

        expect($user->isStudent())->toBeTrue()
            ->and($user->isAdmin())->toBeFalse();
    });
});

describe('management area', function () {
    test('guests are sent to login', function () {
        $this->get(route('academy.manage.index'))->assertRedirect(route('login'));
    });

    test('students are forbidden', function () {
        $student = User::factory()->student()->create();
        $course = makeCourse();

        $this->actingAs($student)->get(route('academy.manage.index'))->assertForbidden();
        $this->actingAs($student)->get(route('academy.manage.create'))->assertForbidden();
        $this->actingAs($student)->post(route('academy.manage.store'), coursePayload())->assertForbidden();
        $this->actingAs($student)->get(route('academy.manage.edit', $course))->assertForbidden();
        $this->actingAs($student)->get(route('academy.manage.content', $course))->assertForbidden();
        $this->actingAs($student)->get(route('academy.manage.enrollments'))->assertForbidden();

        expect(Course::count())->toBe(1);
    });

    test('users with no role are forbidden', function () {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('academy.manage.index'))->assertForbidden();
    });

    test('admins can create a course', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('academy.manage.store'), coursePayload())
            ->assertRedirect(route('academy.manage.index'));

        $course = Course::firstOrFail();

        expect($course->title_en)->toBe('New Course')
            ->and($course->price_cents)->toBe(4950)
            ->and($course->instructor_id)->toBe($admin->id);
    });

    test('instructors manage only their own courses', function () {
        $instructor = User::factory()->instructor()->create();
        $otherInstructor = User::factory()->instructor()->create();
        $ownCourse = makeCourse(['instructor_id' => $instructor->id]);
        $otherCourse = makeCourse(['instructor_id' => $otherInstructor->id, 'slug' => 'other-course']);

        $this->actingAs($instructor)->get(route('academy.manage.edit', $ownCourse))->assertOk();
        $this->actingAs($instructor)->get(route('academy.manage.content', $ownCourse))->assertOk();

        $this->actingAs($instructor)->get(route('academy.manage.edit', $otherCourse))->assertForbidden();
        $this->actingAs($instructor)->get(route('academy.manage.content', $otherCourse))->assertForbidden();
        $this->actingAs($instructor)
            ->put(route('academy.manage.update', $otherCourse), coursePayload(['title_en' => 'Hijacked']))
            ->assertForbidden();

        expect($otherCourse->fresh()->title_en)->toBe('Intro to Editing');
    });

    test('instructors only see their own courses in the list', function () {
        $instructor = User::factory()->instructor()->create();
        makeCourse(['instructor_id' => $instructor->id, 'title_en' => 'My Course']);
        makeCourse(['slug' => 'theirs', 'title_en' => 'Their Course']);

        $this->actingAs($instructor)
            ->get(route('academy.manage.index'))
            ->assertOk()
            ->assertSee('My Course')
            ->assertDontSee('Their Course');
    });

    test('instructors cannot manage enrollments', function () {
        $instructor = User::factory()->instructor()->create();
        $student = User::factory()->student()->create();
        $course = makeCourse(['instructor_id' => $instructor->id]);

        $this->actingAs($instructor)
            ->post(route('academy.manage.enrollments.store'), ['course_id' => $course->id, 'email' => $student->email])
            ->assertForbidden();

        expect(Enrollment::count())->toBe(0);
    });

    test('a module from another course cannot be edited through this course', function () {
        $instructor = User::factory()->instructor()->create();
        $ownCourse = makeCourse(['instructor_id' => $instructor->id]);
        $otherCourse = makeCourse(['slug' => 'other-course']);
        $foreignModule = Module::create(['course_id' => $otherCourse->id, 'title_ar' => 'أصلي', 'position' => 1]);

        $this->actingAs($instructor)
            ->put(route('academy.manage.modules.update', [$ownCourse, $foreignModule]), ['title_ar' => 'مخترق'])
            ->assertNotFound();

        expect($foreignModule->fresh()->title_ar)->toBe('أصلي');
    });
});

describe('enrollments', function () {
    test('admins can grant and revoke access', function () {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();
        $course = makeCourse();

        $this->actingAs($admin)
            ->post(route('academy.manage.enrollments.store'), ['course_id' => $course->id, 'email' => $student->email])
            ->assertSessionHasNoErrors();

        $enrollment = Enrollment::firstOrFail();
        expect($student->isEnrolledIn($course))->toBeTrue();

        $this->actingAs($admin)->delete(route('academy.manage.enrollments.destroy', $enrollment));

        expect($student->isEnrolledIn($course))->toBeFalse();
    });

    test('access cannot be granted to an unverified email', function () {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->unverified()->create();
        $course = makeCourse();

        $this->actingAs($admin)
            ->post(route('academy.manage.enrollments.store'), ['course_id' => $course->id, 'email' => $student->email])
            ->assertSessionHasErrors('email');

        expect(Enrollment::count())->toBe(0);
    });
});

describe('learning', function () {
    test('a student who is not enrolled cannot open the course or its files', function () {
        Storage::fake('local');
        $student = User::factory()->student()->create();
        $course = makeCourse();
        $path = UploadedFile::fake()->create('notes.pdf', 10)->store('academy/lesson-files', 'local');
        $lesson = makeLesson($course, ['type' => Lesson::TYPE_FILE, 'file_path' => $path, 'file_original_name' => 'notes.pdf']);

        $this->actingAs($student)->get(route('academy.learn.course', $course))->assertForbidden();
        $this->actingAs($student)->get(route('academy.learn.lesson', [$course, $lesson]))->assertForbidden();
        $this->actingAs($student)->get(route('academy.learn.attachment', [$course, $lesson]))->assertForbidden();
        $this->actingAs($student)->post(route('academy.learn.complete', [$course, $lesson]))->assertForbidden();
    });

    test('an enrolled student can open the course and download attachments', function () {
        Storage::fake('local');
        $student = User::factory()->student()->create();
        $course = makeCourse();
        $path = UploadedFile::fake()->create('notes.pdf', 10)->store('academy/lesson-files', 'local');
        $lesson = makeLesson($course, ['type' => Lesson::TYPE_FILE, 'file_path' => $path, 'file_original_name' => 'notes.pdf']);
        Enrollment::create(['course_id' => $course->id, 'user_id' => $student->id]);

        $this->actingAs($student)->get(route('academy.learn.course', $course))->assertOk();
        $this->actingAs($student)->get(route('academy.learn.attachment', [$course, $lesson]))->assertDownload('notes.pdf');
    });

    test('enrollment in an unpublished course does not grant access', function () {
        $student = User::factory()->student()->create();
        $course = makeCourse(['status' => Course::STATUS_DRAFT]);
        Enrollment::create(['course_id' => $course->id, 'user_id' => $student->id]);

        $this->actingAs($student)->get(route('academy.learn.course', $course))->assertForbidden();
    });

    test('a lesson from another course cannot be reached through an enrolled course', function () {
        $student = User::factory()->student()->create();
        $enrolledCourse = makeCourse();
        $otherCourse = makeCourse(['slug' => 'other-course']);
        $foreignLesson = makeLesson($otherCourse);
        Enrollment::create(['course_id' => $enrolledCourse->id, 'user_id' => $student->id]);

        $this->actingAs($student)
            ->get(route('academy.learn.lesson', [$enrolledCourse, $foreignLesson]))
            ->assertNotFound();
    });

    test('completing a lesson twice keeps the original completion time', function () {
        $student = User::factory()->student()->create();
        $course = makeCourse();
        $lesson = makeLesson($course);
        Enrollment::create(['course_id' => $course->id, 'user_id' => $student->id]);

        $this->travelTo(now()->subDay());
        $this->actingAs($student)->post(route('academy.learn.complete', [$course, $lesson]));
        $firstCompletion = LessonProgress::firstOrFail()->completed_at;
        $this->travelBack();

        $this->actingAs($student)->post(route('academy.learn.complete', [$course, $lesson]));

        expect(LessonProgress::count())->toBe(1)
            ->and(LessonProgress::firstOrFail()->completed_at->equalTo($firstCompletion))->toBeTrue();
    });
});

describe('public catalog', function () {
    test('draft courses are hidden from guests', function () {
        $draft = makeCourse(['status' => Course::STATUS_DRAFT, 'title_en' => 'Secret Draft']);

        $this->get(route('academy.catalog'))->assertOk()->assertDontSee('Secret Draft');
        $this->get(route('academy.course', $draft))->assertNotFound();
    });

    test('published courses are visible to guests', function () {
        $course = makeCourse(['title_en' => 'Colour Grading Basics']);

        $this->get(route('academy.catalog'))->assertOk();
        $this->get(route('academy.course', $course))->assertOk();
    });
});

describe('player', function () {
    test('opening a course resumes at the first incomplete lesson', function () {
        $student = User::factory()->student()->create();
        $course = makeCourse();
        $first = makeLesson($course, ['title_ar' => 'الأول']);
        $second = Lesson::create(['module_id' => $first->module_id, 'title_ar' => 'الثاني', 'type' => Lesson::TYPE_TEXT, 'position' => 2]);
        Enrollment::create(['course_id' => $course->id, 'user_id' => $student->id]);
        LessonProgress::create(['user_id' => $student->id, 'lesson_id' => $first->id, 'completed_at' => now()]);

        $this->actingAs($student)
            ->get(route('academy.learn.course', $course))
            ->assertOk()
            ->assertViewHas('lesson', fn (Lesson $lesson) => $lesson->id === $second->id)
            ->assertViewHas('previousLesson', fn (?Lesson $lesson) => $lesson?->id === $first->id)
            ->assertViewHas('nextLesson', null);
    });
});

describe('locale', function () {
    test('visitors can switch the interface language', function () {
        $this->get(route('locale.switch', 'ar'))->assertRedirect();

        $this->get(route('home'))
            ->assertSee('dir="rtl"', false)
            ->assertSee('تعلّم الحرفة.');

        $this->get(route('locale.switch', 'en'))->assertRedirect();

        $this->get(route('home'))
            ->assertSee('dir="ltr"', false)
            ->assertSee('Learn the craft.');
    });

    test('with no language chosen, the configured default language is used', function () {
        config(['app.locale' => 'ar']);

        $this->get(route('home'))->assertSee('dir="rtl"', false);
    });

    test('unsupported locales are rejected', function () {
        $this->get('/locale/fr')->assertNotFound();
    });
});

describe('lesson media', function () {
    test('an enrolled student can stream a video inline', function () {
        Storage::fake('local');
        Storage::disk('local')->put('academy/lesson-files/clip.mp4', 'fake-video-bytes');
        $student = User::factory()->student()->create();
        $course = makeCourse();
        $lesson = makeLesson($course, ['type' => Lesson::TYPE_FILE, 'file_path' => 'academy/lesson-files/clip.mp4', 'file_original_name' => 'Scene 1.mp4']);
        Enrollment::create(['course_id' => $course->id, 'user_id' => $student->id]);

        $response = $this->actingAs($student)->get(route('academy.learn.media', [$course, $lesson]));

        $response->assertOk()
            ->assertHeader('Content-Type', 'video/mp4')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        expect($response->headers->get('Content-Disposition'))->toStartWith('inline');
    });

    test('media is not streamed to students who are not enrolled', function () {
        Storage::fake('local');
        Storage::disk('local')->put('academy/lesson-files/clip.mp4', 'fake-video-bytes');
        $student = User::factory()->student()->create();
        $course = makeCourse();
        $lesson = makeLesson($course, ['type' => Lesson::TYPE_FILE, 'file_path' => 'academy/lesson-files/clip.mp4']);

        $this->actingAs($student)->get(route('academy.learn.media', [$course, $lesson]))->assertForbidden();
    });

    test('documents are download-only and never streamed inline', function () {
        Storage::fake('local');
        Storage::disk('local')->put('academy/lesson-files/notes.docx', 'fake-doc');
        $student = User::factory()->student()->create();
        $course = makeCourse();
        $lesson = makeLesson($course, ['type' => Lesson::TYPE_FILE, 'file_path' => 'academy/lesson-files/notes.docx']);
        Enrollment::create(['course_id' => $course->id, 'user_id' => $student->id]);

        $this->actingAs($student)->get(route('academy.learn.media', [$course, $lesson]))->assertNotFound();
    });
});

describe('content editor', function () {
    test('a failed lesson form does not leak its input into other modules\' forms', function () {
        $admin = User::factory()->admin()->create();
        $course = makeCourse();
        $first = Module::create(['course_id' => $course->id, 'title_ar' => 'الوحدة الأولى', 'position' => 1]);
        Module::create(['course_id' => $course->id, 'title_ar' => 'الوحدة الثانية', 'position' => 2]);

        $this->actingAs($admin)
            ->from(route('academy.manage.content', $course))
            ->post(route('academy.manage.lessons.store', [$course, $first]), [
                'form' => 'lesson',
                'module_id' => $first->id,
                'title_ar' => '',
                'content_ar' => 'نص-مميز-للاختبار',
            ])
            ->assertSessionHasErrors('title_ar');

        $html = $this->actingAs($admin)->get(route('academy.manage.content', $course))->assertOk()->getContent();

        expect(substr_count($html, 'نص-مميز-للاختبار'))->toBe(1);
    });
});

describe('live sessions and links', function () {
    test('a lesson can be scheduled with a meeting link and extra links, entered in school time', function () {
        $admin = User::factory()->admin()->create();
        $course = makeCourse(['format' => 'live']);
        $lesson = makeLesson($course);

        $this->actingAs($admin)
            ->put(route('academy.manage.lessons.update', [$course, $lesson]), [
                'title_ar' => 'الجلسة الأولى',
                'meeting_url' => 'https://zoom.us/j/123456789',
                'session_starts_at' => '2026-12-01T19:00',
                'session_duration_minutes' => 90,
                'links' => [
                    ['label' => 'Slides', 'url' => 'https://drive.google.com/slides'],
                    ['label' => '', 'url' => ''],
                ],
            ])
            ->assertSessionHasNoErrors();

        $lesson->refresh()->load('links');

        expect($lesson->meeting_url)->toBe('https://zoom.us/j/123456789')
            // 19:00 in Amman (UTC+3) is stored as 16:00 UTC.
            ->and($lesson->session_starts_at->utc()->format('Y-m-d H:i'))->toBe('2026-12-01 16:00')
            ->and($lesson->localSessionStart()->format('H:i'))->toBe('19:00')
            ->and($lesson->session_duration_minutes)->toBe(90)
            ->and($lesson->links)->toHaveCount(1)
            ->and($lesson->links->first()->label)->toBe('Slides');
    });

    test('meeting and extra links must be https', function (string $field, string $url) {
        $admin = User::factory()->admin()->create();
        $course = makeCourse();
        $lesson = makeLesson($course);

        $payload = ['title_ar' => 'درس'];
        data_set($payload, $field, $url);
        if ($field === 'links.0.url') {
            data_set($payload, 'links.0.label', 'Link');
        }

        $this->actingAs($admin)
            ->put(route('academy.manage.lessons.update', [$course, $lesson]), $payload)
            ->assertSessionHasErrors($field);
    })->with([
        'javascript meeting link' => ['meeting_url', 'javascript:alert(1)'],
        'plain http meeting link' => ['meeting_url', 'http://zoom.us/j/1'],
        'javascript extra link' => ['links.0.url', 'javascript:alert(1)'],
    ]);

    test('an enrolled student sees the join link and session time; others cannot reach it', function () {
        $student = User::factory()->student()->create();
        $outsider = User::factory()->student()->create();
        $course = makeCourse(['format' => 'live']);
        $lesson = makeLesson($course, [
            'meeting_url' => 'https://zoom.us/j/987654321',
            'session_starts_at' => now()->addDay(),
            'session_duration_minutes' => 60,
        ]);
        Enrollment::create(['course_id' => $course->id, 'user_id' => $student->id]);

        $this->actingAs($student)
            ->get(route('academy.learn.lesson', [$course, $lesson]))
            ->assertOk()
            ->assertSee('https://zoom.us/j/987654321');

        $this->actingAs($student)
            ->get(route('academy.learn.dashboard'))
            ->assertSee('https://zoom.us/j/987654321');

        $this->actingAs($outsider)
            ->get(route('academy.learn.lesson', [$course, $lesson]))
            ->assertForbidden();

        $this->get(route('academy.course', $course))
            ->assertOk()
            ->assertDontSee('zoom.us/j/987654321');
    });

    test('session state follows the clock', function () {
        $lesson = new Lesson(['session_starts_at' => now()->addHour(), 'session_duration_minutes' => 60]);

        expect($lesson->sessionState(now()))->toBe('upcoming')
            ->and($lesson->sessionState(now()->addMinutes(50)))->toBe('soon')
            ->and($lesson->sessionState(now()->addMinutes(70)))->toBe('live')
            ->and($lesson->sessionState(now()->addMinutes(130)))->toBe('ended');
    });
});
