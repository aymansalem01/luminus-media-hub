<?php

use App\Enums\AccountType;
use App\Models\Lms\Course;
use App\Models\Lms\LiveSession;
use App\Models\Lms\Program;
use App\Models\Lms\Topic;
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
        'title' => 'Shot review', 'starts_at' => now()->addDay()->format('Y-m-d\TH:i'),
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

        expect(LiveSession::count())->toBe(1)->and($session->fresh()->title)->toBe('Shot review');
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
    beforeEach(function () {
        Storage::fake('local');
        $this->lesson = $this->course->lessons()->create(['title_en' => 'The Shot', 'title_ar' => 'اللقطة', 'position' => 1]);
        $this->add = fn (array $data) => $this->actingAs($this->instructor)->post(route('lms.topics.store', [$this->course, $this->lesson]), $data);
        $this->latest = fn () => Topic::where('lesson_id', $this->lesson->id)->orderByDesc('id')->firstOrFail();
    });

    it('shows the class with its lessons as folders in a tree, open to students', function () {
        $topic = $this->lesson->topics()->create(['type' => 'page', 'title_en' => 'Shot sizes', 'title_ar' => 'أحجام اللقطات', 'body_en' => 'Wide and close.']);

        $this->actingAs($this->student)->withSession(['locale' => 'en']);
        $this->get(route('lms.course.content', $this->course))->assertOk()->assertSee('Intro to Film')->assertSee('The Shot');
        $this->get(route('lms.lesson', [$this->course, $this->lesson]))->assertOk()->assertSee('Shot sizes')->assertDontSee('kind=page');
        $this->get(route('lms.topic', [$this->course, $topic]))->assertOk()->assertSee('Wide and close.');

        $this->actingAs($this->instructor)->get(route('lms.lesson', [$this->course, $this->lesson]))->assertSee('kind=page')->assertSee('kind=drawing')->assertSee('kind=upload');
    });

    it('lets an instructor write a page, with formatting but never raw HTML', function () {
        ($this->add)(['kind' => 'page', 'title' => 'Framing', 'body' => "# Rule of thirds\n\n**Bold** text <script>alert(1)</script> [x](javascript:alert(1))"])->assertSessionHasNoErrors();

        $topic = ($this->latest)();
        expect($topic->type)->toBe('page')->and($topic->title_ar)->toBe('Framing');

        $page = $this->actingAs($this->student)->withSession(['locale' => 'en'])->get(route('lms.topic', [$this->course, $topic]))->assertOk()->getContent();
        expect($page)->toContain('<h1>Rule of thirds</h1>')->toContain('<strong>Bold</strong>')
            ->not->toContain('<script>alert(1)</script>')->not->toContain('javascript:alert');
    });

    it('uploads PDFs, videos and images that open in the page, and keeps other files as downloads', function () {
        ($this->add)(['kind' => 'upload', 'title' => 'Notes', 'file' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf')])->assertSessionHasNoErrors();
        $pdf = ($this->latest)();
        ($this->add)(['kind' => 'upload', 'title' => 'Still', 'file' => UploadedFile::fake()->image('still.jpg')])->assertSessionHasNoErrors();
        $image = ($this->latest)();
        ($this->add)(['kind' => 'upload', 'title' => 'Clip', 'file' => UploadedFile::fake()->create('clip.mp4', 500, 'video/mp4')])->assertSessionHasNoErrors();
        $video = ($this->latest)();
        ($this->add)(['kind' => 'upload', 'title' => 'Pack', 'file' => UploadedFile::fake()->create('pack.zip', 50, 'application/zip')])->assertSessionHasNoErrors();
        $zip = ($this->latest)();

        expect($image->type)->toBe('image')->and($image->canShowInline())->toBeTrue()->and($zip->canShowInline())->toBeFalse();
        Storage::disk('local')->assertExists($image->file_path);

        $this->actingAs($this->student);
        $this->get(route('lms.topic', [$this->course, $image]))->assertOk()->assertSee('<img', false);
        $this->get(route('lms.topic.file', [$this->course, $image]))->assertOk()->assertHeader('Content-Disposition', 'inline');
        expect($this->get(route('lms.topic.file', [$this->course, $zip]))->assertOk()->headers->get('Content-Disposition'))->toContain('attachment');
        expect($this->get(route('lms.topic.file', [$this->course, $image, 'download' => 1]))->headers->get('Content-Disposition'))->toContain('attachment');

        ($this->add)(['kind' => 'upload', 'title' => 'Bad', 'file' => UploadedFile::fake()->create('run.php', 10, 'application/x-php')])->assertSessionHasErrors('file');
        ($this->add)(['kind' => 'upload', 'title' => 'Bad', 'file' => UploadedFile::fake()->create('page.svg', 10, 'image/svg+xml')])->assertSessionHasErrors('file');
    });

    it('plays YouTube and Vimeo links in the page and refuses unsafe links', function () {
        ($this->add)(['kind' => 'link', 'title' => 'Lesson video', 'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'])->assertSessionHasNoErrors();
        $video = ($this->latest)();
        expect($video->type)->toBe('video')->and($video->embedUrl())->toBe('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ');

        ($this->add)(['kind' => 'link', 'title' => 'Reading', 'url' => 'https://example.com/article'])->assertSessionHasNoErrors();
        expect(($this->latest)()->type)->toBe('link');

        ($this->add)(['kind' => 'link', 'title' => 'Bad', 'url' => 'javascript:alert(1)'])->assertSessionHasErrors('url');
        ($this->add)(['kind' => 'link', 'title' => 'Bad', 'url' => 'http://insecure.example.com'])->assertSessionHasErrors('url');

        $this->actingAs($this->student)->get(route('lms.topic', [$this->course, $video]))->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ');
    });

    it('saves a drawing as a real PNG and rejects anything else', function () {
        $image = imagecreatetruecolor(40, 30);
        ob_start();
        imagepng($image);
        $png = 'data:image/png;base64,'.base64_encode(ob_get_clean());

        ($this->add)(['kind' => 'drawing', 'title' => 'مخطط اللقطة', 'drawing' => $png])->assertSessionHasNoErrors();
        $drawing = ($this->latest)();
        expect($drawing->type)->toBe('drawing')->and($drawing->file_mime)->toBe('image/png')->and($drawing->title_en)->toBe('مخطط اللقطة');
        Storage::disk('local')->assertExists($drawing->file_path);

        ($this->add)(['kind' => 'drawing', 'title' => 'Bad', 'drawing' => 'data:image/png;base64,'.base64_encode('<?php echo 1;')])->assertSessionHasErrors('drawing');
        ($this->add)(['kind' => 'drawing', 'title' => 'Bad', 'drawing' => 'data:text/html;base64,'.base64_encode('<script>')])->assertSessionHasErrors('drawing');

        // Editing the title without redrawing keeps the saved picture.
        $this->put(route('lms.topics.update', [$this->course, $drawing]), ['title' => 'Shot plan'])->assertSessionHasNoErrors();
        expect($drawing->fresh()->file_path)->toBe($drawing->file_path)->and($drawing->fresh()->title_en)->toBe('Shot plan');
        $this->get(route('lms.topics.edit', [$this->course, $drawing]))->assertOk()->assertSee('draw-canvas');
    });

    it('reorders lessons and topics', function () {
        $second = $this->course->lessons()->create(['title_en' => 'Lighting', 'title_ar' => 'الإضاءة', 'position' => 2]);
        $a = $this->lesson->topics()->create(['title_en' => 'A', 'title_ar' => 'أ', 'position' => 1]);
        $b = $this->lesson->topics()->create(['title_en' => 'B', 'title_ar' => 'ب', 'position' => 2]);

        $this->actingAs($this->instructor);
        $this->post(route('lms.lessons.move', [$this->course, $second]), ['direction' => 'up']);
        $this->post(route('lms.topics.move', [$this->course, $b]), ['direction' => 'up']);

        expect($this->course->lessons()->pluck('title_en')->all())->toBe(['Lighting', 'The Shot'])
            ->and($this->lesson->topics()->pluck('title_en')->all())->toBe(['B', 'A']);
    });

    it('keeps students from adding, editing, moving or deleting content', function () {
        $topic = $this->lesson->topics()->create(['title_en' => 'T', 'title_ar' => 'م']);

        $this->actingAs($this->student);
        $this->post(route('lms.lessons.store', $this->course), ['title' => 'X'])->assertForbidden();
        $this->put(route('lms.lessons.update', [$this->course, $this->lesson]), ['title' => 'X'])->assertForbidden();
        $this->post(route('lms.lessons.move', [$this->course, $this->lesson]), ['direction' => 'up'])->assertForbidden();
        $this->delete(route('lms.lessons.destroy', [$this->course, $this->lesson]))->assertForbidden();
        $this->get(route('lms.topics.create', [$this->course, $this->lesson]))->assertForbidden();
        $this->post(route('lms.topics.store', [$this->course, $this->lesson]), ['kind' => 'page', 'title' => 'X'])->assertForbidden();
        $this->get(route('lms.topics.edit', [$this->course, $topic]))->assertForbidden();
        $this->put(route('lms.topics.update', [$this->course, $topic]), ['title' => 'X'])->assertForbidden();
        $this->delete(route('lms.topics.destroy', [$this->course, $topic]))->assertForbidden();

        expect($topic->fresh()->title_en)->toBe('T');
    });

    it('does not serve a topic or lesson through a different course', function () {
        $topic = $this->lesson->topics()->create(['title_en' => 'T', 'title_ar' => 'م']);
        $mine = lmsCourse();
        $outsider = User::factory()->schoolStudent()->create();
        $mine->students()->attach($outsider);

        $this->actingAs($outsider);
        $this->get(route('lms.topic', [$mine, $topic]))->assertNotFound();
        $this->get(route('lms.lesson', [$mine, $this->lesson]))->assertNotFound();
        $this->get(route('lms.topic', [$this->course, $topic]))->assertForbidden();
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
        Program::create(['qualification' => 'ba', 'name_en' => 'Film Production', 'name_ar' => 'الإنتاج السينمائي']);
        $csv = "\xEF\xBB\xBFcode,title_en,title_ar,program,instructor_emails,status\n"
            ."film101,Intro to Film,مقدمة في السينما,Film Production,{$this->instructor->email},published\n"
            ."AUD101,Audio Basics,أساسيات الصوت,,nobody@example.com,draft\n"
            .",Missing code,بلا رمز,,,\n";

        $this->actingAs($this->admin)->post(route('lms.admin.import.courses'), ['file' => csvFile($csv)])->assertSessionHas('import');

        $film = Course::where('code', 'FILM101')->firstOrFail();
        expect($film->title_ar)->toBe('مقدمة في السينما')
            ->and($film->isPublished())->toBeTrue()
            ->and($film->programs->first()->name_en)->toBe('Film Production')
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
        $this->get(route('lms.lesson', [$this->course, $lesson]))->assertOk();
        foreach (['page', 'upload', 'link', 'drawing'] as $kind) {
            $this->get(route('lms.topics.create', [$this->course, $lesson, 'kind' => $kind]))->assertOk();
        }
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
    $this->actingAs($this->student)->get(route('lms.course.content', $this->course))->assertOk();
    $this->actingAs($this->student)->get(route('lms.course.live', $this->course))->assertOk()->assertDontSee('name="meeting_url"', false);
    $this->actingAs($this->instructor)->get(route('lms.course.live', $this->course))->assertSee('name="meeting_url"', false);
});

describe('student numbers', function () {
    it('imports the student number from the CSV, matches by email, and never moves a number to someone else', function () {
        Notification::fake();
        $this->student->forceFill(['student_number' => '2025001'])->save();
        $csv = "student_number,name,email,program,subject_codes\n"
            ."2026001,New Student,new@example.com,,{$this->course->code}\n"
            ."2025999,{$this->student->name},{$this->student->email},,\n"
            ."2026001,Clash,clash@example.com,,\n"
            ."bad number!,Bad,bad@example.com,,\n";

        $this->actingAs($this->admin)->post(route('lms.admin.import.students'), ['file' => csvFile($csv)])->assertSessionHas('import');

        expect(User::where('email', 'new@example.com')->value('student_number'))->toBe('2026001')
            ->and($this->student->fresh()->student_number)->toBe('2025999')
            ->and(User::where('email', 'clash@example.com')->exists())->toBeFalse()
            ->and(User::where('email', 'bad@example.com')->exists())->toBeFalse()
            ->and(session('import')['problems'])->toHaveCount(2);

        // Old files without the column still work.
        $this->post(route('lms.admin.import.students'), ['file' => csvFile("name,email\nNo Number,nonum@example.com\n")])->assertSessionHas('import');
        expect(User::where('email', 'nonum@example.com')->value('student_number'))->toBeNull();
    });

    it('puts student_number first in the downloadable template', function () {
        $content = $this->actingAs($this->admin)->get(route('lms.admin.template', 'students'))->assertOk()->streamedContent();

        expect($content)->toContain('student_number,name,email,program,subject_codes');
    });

    it('shows the number before the name and lists students by number', function () {
        $first = User::factory()->schoolStudent()->create(['name' => 'Zed']);
        $first->forceFill(['student_number' => '1000'])->save();
        $this->student->forceFill(['student_number' => '2000'])->save();
        $this->course->students()->attach($first);
        $item = $this->course->gradeItems()->create(['name' => 'Exam', 'max_score' => 10, 'linked_type' => 'manual']);

        $page = $this->actingAs($this->instructor)->get(route('lms.grading', $this->course))->assertOk()->getContent();
        expect(strpos($page, '1000'))->toBeLessThan(strpos($page, 'Zed'))
            ->and(strpos($page, 'Zed'))->toBeLessThan(strpos($page, '2000'));

        $this->actingAs($this->admin)->get(route('lms.admin.course', $this->course))->assertOk()->assertSeeInOrder(['1000', 'Zed']);
    });

    it('lets admins set a unique student number on an account', function () {
        $this->actingAs($this->admin);
        $other = User::factory()->schoolStudent()->create();
        $other->forceFill(['student_number' => '5555'])->save();

        $this->put(route('admin.users.update', $this->student), ['name' => 'S', 'email' => $this->student->email, 'student_number' => '5555'])->assertSessionHasErrors('student_number');
        $this->put(route('admin.users.update', $this->student), ['name' => 'S', 'email' => $this->student->email, 'student_number' => '7777'])->assertSessionHasNoErrors();
        expect($this->student->fresh()->student_number)->toBe('7777');
        $this->get(route('admin.users.index', ['q' => '7777']))->assertOk()->assertSee($this->student->email);
    });
});

it('reads subject_code and finds programs by name only', function () {
    Program::create(['qualification' => 'ba', 'name_en' => 'Film', 'name_ar' => 'سينما']);
    $csv = "subject_code,title_en,title_ar,program\nAUD200,Audio Post,ما بعد الصوت,سينما\n";

    $this->actingAs($this->admin)->post(route('lms.admin.import.courses'), ['file' => csvFile($csv)])->assertSessionHas('import');

    expect(Course::where('code', 'AUD200')->first()->programs->first()->name_en)->toBe('Film');
    // The template starts with a byte-order mark so Excel opens the Arabic correctly.
    expect(ltrim($this->get(route('lms.admin.template', 'courses'))->streamedContent(), "\xEF\xBB\xBF"))->toStartWith('course_code,');
});
