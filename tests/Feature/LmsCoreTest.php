<?php

use App\Enums\AccountType;
use App\Models\Lms\Course;
use App\Models\Lms\LiveSession;
use App\Models\User;
use App\Notifications\SetPasswordNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

function lmsCourse(array $attributes = []): Course
{
    return Course::create(array_merge([
        'code' => 'C'.fake()->unique()->numerify('####'),
        'title_en' => 'Intro to Film', 'title_ar' => 'مقدمة في السينما',
        'status' => Course::STATUS_PUBLISHED,
    ], $attributes));
}

function liveInput(array $overrides = []): array
{
    return array_merge([
        'title' => 'Week 1', 'starts_at' => now()->addDay()->format('Y-m-d\TH:i'),
        'duration_minutes' => 60, 'meeting_url' => 'https://meet.example.com/abc',
    ], $overrides);
}

function csvFile(string $content): UploadedFile
{
    return UploadedFile::fake()->createWithContent('list.csv', $content);
}

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->instructor = User::factory()->instructor()->create();
    $this->student = User::factory()->schoolStudent()->create();
    $this->course = lmsCourse();
    $this->course->instructors()->attach($this->instructor);
    $this->course->students()->attach($this->student);
});

describe('live classes', function () {
    it('never lets a student create, change or delete a live class', function () {
        $session = $this->course->liveSessions()->create(liveInput(['starts_at' => now()->addDay()]));

        $this->actingAs($this->student);
        $this->post(route('lms.live.store', $this->course), liveInput())->assertForbidden();
        $this->put(route('lms.live.update', [$this->course, $session]), liveInput(['title' => 'Hacked']))->assertForbidden();
        $this->delete(route('lms.live.destroy', [$this->course, $session]))->assertForbidden();

        expect(LiveSession::count())->toBe(1)->and($session->fresh()->title)->toBe('Week 1');
    });

    it('lets an enrolled student join, and nobody outside the course', function () {
        $session = $this->course->liveSessions()->create(liveInput(['starts_at' => now()->addDay()]));

        $this->actingAs($this->student)->get(route('lms.live.join', [$this->course, $session]))->assertRedirect('https://meet.example.com/abc');
        $this->actingAs($this->student)->get(route('lms.course', $this->course))->assertOk()->assertDontSee('meet.example.com');

        $this->actingAs(User::factory()->schoolStudent()->create())->get(route('lms.live.join', [$this->course, $session]))->assertForbidden();
    });

    it('lets the course instructor schedule one, with a safe https link only', function () {
        $this->actingAs($this->instructor);
        $this->post(route('lms.live.store', $this->course), liveInput())->assertSessionHasNoErrors();
        $this->post(route('lms.live.store', $this->course), liveInput(['meeting_url' => 'javascript:alert(1)']))->assertSessionHasErrors('meeting_url');
        $this->post(route('lms.live.store', $this->course), liveInput(['meeting_url' => 'http://insecure.example.com']))->assertSessionHasErrors('meeting_url');

        expect(LiveSession::count())->toBe(1);
    });

    it('stops an instructor managing a course they do not teach', function () {
        $this->actingAs(User::factory()->instructor()->create())
            ->post(route('lms.live.store', $this->course), liveInput())->assertForbidden();
    });
});

describe('who can enter', function () {
    it('keeps short-course students and buyers out of the LMS', function () {
        foreach ([User::factory()->create(), User::factory()->buyer()->create()] as $outsider) {
            $this->course->students()->attach($outsider);
            $this->actingAs($outsider)->get(route('lms.home'))->assertForbidden();
            $this->actingAs($outsider)->get(route('lms.course', $this->course))->assertForbidden();
        }
    });

    it('hides draft courses from students and shows each person only their courses', function () {
        $draft = lmsCourse(['status' => Course::STATUS_DRAFT]);
        $draft->students()->attach($this->student);
        $other = lmsCourse();

        $this->actingAs($this->student)->get(route('lms.course', $draft))->assertForbidden();
        $this->actingAs($this->student)->get(route('lms.course', $other))->assertForbidden();
        $this->actingAs($this->student)->get(route('lms.home'))->assertOk()->assertSee($this->course->code)->assertDontSee($other->code);
        $this->actingAs($this->admin)->get(route('lms.home'))->assertSee($other->code);
    });

    it('shows guests the sign-in page', function () {
        $this->get(route('lms.home'))->assertOk();
        $this->get(route('lms.course', $this->course))->assertRedirect(route('login'));
    });
});

describe('content', function () {
    it('lets instructors build lessons and topics that students can read but not change', function () {
        Storage::fake('local');
        $this->actingAs($this->instructor);
        $this->post(route('lms.lessons.store', $this->course), ['title_en' => 'Week 1', 'title_ar' => 'الأسبوع الأول'])->assertSessionHasNoErrors();
        $lesson = $this->course->lessons()->first();

        $this->post(route('lms.topics.store', [$this->course, $lesson]), [
            'title_en' => 'Framing', 'title_ar' => 'التأطير', 'body_en' => "Line one\n<script>x</script>",
            'file' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $topic = $lesson->topics()->first();
        Storage::disk('local')->assertExists($topic->file_path);

        $this->post(route('lms.topics.store', [$this->course, $lesson]), [
            'title_en' => 'Bad', 'title_ar' => 'سيئ', 'file' => UploadedFile::fake()->create('run.php', 10, 'application/x-php'),
        ])->assertSessionHasErrors('file');

        $this->actingAs($this->student);
        $this->withSession(['locale' => 'en'])->get(route('lms.topic', [$this->course, $topic]))->assertOk()->assertSee('Framing')->assertDontSee('<script>x</script>', false);
        $this->get(route('lms.topic.file', [$this->course, $topic]))->assertOk();
        $this->post(route('lms.lessons.store', $this->course), ['title_en' => 'X', 'title_ar' => 'س'])->assertForbidden();
        $this->delete(route('lms.topics.destroy', [$this->course, $topic]))->assertForbidden();
        $this->get(route('lms.topics.edit', [$this->course, $topic]))->assertForbidden();
    });

    it('does not serve a topic through a different course', function () {
        $lesson = $this->course->lessons()->create(['title_en' => 'L', 'title_ar' => 'د']);
        $topic = $lesson->topics()->create(['title_en' => 'T', 'title_ar' => 'م']);
        $mine = lmsCourse();
        $outsider = User::factory()->schoolStudent()->create();
        $mine->students()->attach($outsider);

        $this->actingAs($outsider)->get(route('lms.topic', [$mine, $topic]))->assertNotFound();
    });
});

describe('admin setup and CSV imports', function () {
    it('is for admins only', function () {
        foreach ([$this->instructor, $this->student] as $user) {
            $this->actingAs($user)->get(route('lms.admin.index'))->assertForbidden();
            $this->actingAs($user)->post(route('lms.admin.import.students'), ['file' => csvFile("name,email\nA,a@example.com\n")])->assertForbidden();
            $this->actingAs($user)->post(route('lms.admin.members.add', [$this->course, 'students']), ['email' => $this->student->email])->assertForbidden();
        }
        $this->actingAs($this->admin)->get(route('lms.admin.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('lms.admin.course', $this->course))->assertOk();
    });

    it('imports courses from CSV and updates existing codes', function () {
        $csv = "\xEF\xBB\xBFcode,title_en,title_ar,program,instructor_emails,status\n"
            ."film101,Intro to Film,مقدمة في السينما,Film Production,{$this->instructor->email},published\n"
            ."AUD101,Audio Basics,أساسيات الصوت,,nobody@example.com,draft\n"
            .",Missing code,بلا رمز,,,\n";

        $this->actingAs($this->admin)->post(route('lms.admin.import.courses'), ['file' => csvFile($csv)])->assertSessionHas('import');

        $film = Course::where('code', 'FILM101')->firstOrFail();
        expect($film->title_ar)->toBe('مقدمة في السينما')
            ->and($film->isPublished())->toBeTrue()
            ->and($film->program->name_en)->toBe('Film Production')
            ->and($film->isTaughtBy($this->instructor))->toBeTrue()
            ->and(Course::where('code', 'AUD101')->first()->isPublished())->toBeFalse()
            ->and(session('import')['created'])->toBe(2)
            ->and(session('import')['problems'])->toHaveCount(2);

        $this->post(route('lms.admin.import.courses'), ['file' => csvFile("code,title_en,title_ar\nFILM101,Film One,السينما\n")]);
        expect($film->fresh()->title_en)->toBe('Film One')->and(Course::where('code', 'FILM101')->count())->toBe(1);
    });

    it('imports a student list: creates accounts, emails set-password links, enrols', function () {
        Notification::fake();
        $shortCourseStudent = User::factory()->create();
        $csv = "name;email;course_codes\n"
            ."Sara Ahmad;Sara@Example.com;{$this->course->code} NOPE1\n"
            ."{$this->student->name};{$this->student->email};{$this->course->code}\n"
            ."Other;{$shortCourseStudent->email};{$this->course->code}\n"
            ."No Email;not-an-email;\n";

        $this->actingAs($this->admin)->post(route('lms.admin.import.students'), ['file' => csvFile($csv)])->assertSessionHas('import');

        $sara = User::where('email', 'sara@example.com')->firstOrFail();
        expect($sara->account_type)->toBe(AccountType::SchoolStudent)
            ->and($sara->isStudent())->toBeTrue()
            ->and($this->course->hasStudent($sara))->toBeTrue()
            ->and($this->course->hasStudent($shortCourseStudent))->toBeFalse()
            ->and($shortCourseStudent->fresh()->account_type)->toBe(AccountType::ShortCourseStudent)
            ->and($this->course->students()->count())->toBe(2)
            ->and(session('import')['created'])->toBe(1)
            ->and(session('import')['problems'])->toHaveCount(3);

        Notification::assertSentTo($sara, SetPasswordNotification::class);
        Notification::assertNotSentTo($this->student, SetPasswordNotification::class);
    });

    it('rejects files that are not CSV or lack the columns', function () {
        $this->actingAs($this->admin);
        $this->post(route('lms.admin.import.students'), ['file' => UploadedFile::fake()->create('x.exe', 10, 'application/octet-stream')])->assertSessionHasErrors('file');
        $this->post(route('lms.admin.import.students'), ['file' => csvFile("fullname,mail\nA,a@example.com\n")])->assertSessionHasErrors('file');
    });

    it('adds members by email only when the account type fits', function () {
        $this->actingAs($this->admin);
        $newStudent = User::factory()->schoolStudent()->create();

        $this->post(route('lms.admin.members.add', [$this->course, 'students']), ['email' => $newStudent->email])->assertSessionHasNoErrors();
        $this->post(route('lms.admin.members.add', [$this->course, 'students']), ['email' => User::factory()->buyer()->create()->email])->assertSessionHasErrors('email');
        $this->post(route('lms.admin.members.add', [$this->course, 'instructors']), ['email' => $newStudent->email])->assertSessionHasErrors('email');

        expect($this->course->hasStudent($newStudent))->toBeTrue();
    });
});

it('renders every LMS screen in Arabic and English', function () {
    $lesson = $this->course->lessons()->create(['title_en' => 'L', 'title_ar' => 'د']);
    $topic = $lesson->topics()->create(['title_en' => 'T', 'title_ar' => 'م']);
    $this->course->liveSessions()->create(liveInput(['starts_at' => now()->addDay()]));

    foreach (['ar', 'en'] as $locale) {
        $this->actingAs($this->instructor)->withSession(['locale' => $locale]);
        $this->get(route('lms.home'))->assertOk();
        $this->get(route('lms.course', $this->course))->assertOk();
        $this->get(route('lms.course.live', $this->course))->assertOk();
        $this->get(route('lms.course.content', $this->course))->assertOk();
        $this->get(route('lms.courses'))->assertOk();
        $this->get(route('lms.live'))->assertOk();
        $this->get(route('lms.topic', [$this->course, $topic]))->assertOk();
        $this->get(route('lms.topics.edit', [$this->course, $topic]))->assertOk();
        $this->get(route('lms.topics.create', [$this->course, $lesson]))->assertOk();
    }
});

it('gives every role its own dashboard and keeps the content tab for teachers', function () {
    foreach ([$this->student, $this->instructor, $this->admin] as $user) {
        $this->actingAs($user)->get(route('lms.home'))->assertOk()->assertSee($this->course->code);
    }
    $this->actingAs($this->admin)->get(route('lms.admin.index'))->assertOk();
    $this->actingAs($this->student)->get(route('lms.course.content', $this->course))->assertForbidden();
    $this->actingAs($this->student)->get(route('lms.course.live', $this->course))->assertOk()->assertDontSee('name="meeting_url"', false);
    $this->actingAs($this->instructor)->get(route('lms.course.live', $this->course))->assertSee('name="meeting_url"', false);
});
