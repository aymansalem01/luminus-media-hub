<?php

use App\Models\Lms\Course;
use App\Models\Lms\Program;
use App\Models\User;
use Illuminate\Http\UploadedFile;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

function planCsv(string $content): UploadedFile
{
    return UploadedFile::fake()->createWithContent('import.csv', "\xEF\xBB\xBF".$content);
}

it('requires a qualification level and allows the same name at different levels', function () {
    $this->actingAs($this->admin);

    $this->post(route('lms.admin.programs.store'), ['name_en' => 'Film', 'name_ar' => 'سينما'])->assertSessionHasErrors('qualification');
    $this->post(route('lms.admin.programs.store'), ['qualification' => 'phd', 'name_en' => 'Film'])->assertSessionHasErrors('qualification');
    $this->post(route('lms.admin.programs.store'), ['qualification' => 'ba'])->assertSessionHasErrors(['name_en', 'name_ar']);

    $this->post(route('lms.admin.programs.store'), ['code' => '6101', 'qualification' => 'ba', 'name_en' => 'Film', 'credit_hours' => 132])->assertSessionHasNoErrors();
    $this->post(route('lms.admin.programs.store'), ['qualification' => 'diploma_2', 'name_en' => 'Film', 'name_ar' => 'سينما'])->assertSessionHasNoErrors();
    $this->post(route('lms.admin.programs.store'), ['qualification' => 'ba', 'name_en' => 'Film', 'name_ar' => 'سينما'])->assertSessionHasErrors('name_en');
    $this->post(route('lms.admin.programs.store'), ['code' => '6101', 'qualification' => 'diploma_1', 'name_en' => 'Other'])->assertSessionHasErrors('code');
    $this->post(route('lms.admin.programs.store'), ['code' => '61 01;', 'qualification' => 'diploma_1', 'name_en' => 'Other'])->assertSessionHasErrors('code');

    expect(Program::count())->toBe(2);
    $this->get(route('lms.admin.programs'))->assertOk()->assertSee('Bachelor (BA)')->assertSee('Diploma (2 years)')->assertSee('6101');
});

it('imports the study plan programs file as it is', function () {
    $csv = "code,name,description,color,icon\n"
        ."M253,Audio Production,Audio Production 2026 · 72 credit hours · 20261 - 2026/2027,#f59e0b,🎵\n"
        ."6101,Digital Filmmaking,Digital Filmmaking 2026 · 72 credit hours · 20261 - 2026/2027,#ef4444,🎬\n"
        ."M10,Animation Arts,Associate Degree/Game Arts and Animation2025 · 81 credit hours · 20241 - 2024/2025,#8b5cf6,🎮\n";

    $this->actingAs($this->admin)->post(route('lms.admin.import.programs'), ['file' => planCsv($csv)])->assertSessionHas('import');

    $film = Program::where('code', '6101')->firstOrFail();
    expect(Program::count())->toBe(3)
        ->and($film->name_en)->toBe('Digital Filmmaking')
        ->and($film->credit_hours)->toBe(72)
        ->and(Program::where('code', 'M10')->first()->credit_hours)->toBe(81)
        ->and(collect(session('import')['problems'])->join(' '))->toContain('no qualification level');

    // Importing again updates instead of duplicating, and keeps a level set by hand.
    $film->update(['qualification' => 'diploma_2']);
    $this->post(route('lms.admin.import.programs'), ['file' => planCsv($csv)]);
    expect(Program::count())->toBe(3)->and($film->fresh()->qualification)->toBe('diploma_2');

    $this->get(route('lms.admin.programs'))->assertOk()->assertSee('M253')->assertSee(__('Level not set'));
});

it('imports the study plan courses file with types, programs, credit hours and prerequisites', function () {
    foreach (['M253' => 'Audio Production', '6101' => 'Digital Filmmaking', 'M248' => 'Interactive Multimedia'] as $code => $name) {
        Program::create(['code' => $code, 'name_en' => $name, 'name_ar' => '', 'qualification' => 'diploma_2']);
    }

    // Prerequisite listed before its course, Arabic-only and English-only titles, as in the real file.
    $csv = "course_code,title,description,course_type,credit_hours,prerequisites,programs\n"
        ."600021201,600021201 - Applied English,3 credit hours · Prerequisite: 020000992,university,3,020000992,M253;6101;M248\n"
        ."020000992,020000992 - English 99,3 credit hours,university,3,,M253;6101;M248\n"
        ."610011301,610011301 - صناعة الإعلام الإبداعي,3 credit hours,sae_core,3,,M253;6101;M248\n"
        ."610211401,610211401 - علوم وأساسيات الصوت,3 credit hours,program,3,,M253\n"
        ."610212404,610212404 - إنتاج الصوت في الوسائط المتعددة,3 credit hours,program,3,610211401 NOPE1,M253\n"
        ."610299999,Bad type,3 credit hours,elective,3,,XX9\n";

    $this->actingAs($this->admin)->post(route('lms.admin.import.courses'), ['file' => planCsv($csv)])->assertSessionHas('import');

    $applied = Course::where('code', '600021201')->firstOrFail();
    $faculty = Course::where('code', '610011301')->firstOrFail();
    $audio = Course::where('code', '610212404')->firstOrFail();
    $problems = collect(session('import')['problems'])->join(' ');

    expect(Course::count())->toBe(6)
        ->and($applied->title_en)->toBe('Applied English')
        ->and($applied->requirement)->toBe('university')
        ->and($applied->credit_hours)->toBe(3)
        ->and($applied->programs->pluck('code')->sort()->values()->all())->toBe(['6101', 'M248', 'M253'])
        ->and($applied->prerequisites->pluck('code')->all())->toBe(['020000992'])
        ->and($faculty->requirement)->toBe('faculty')
        ->and($faculty->title_ar)->toBe('صناعة الإعلام الإبداعي')
        ->and($faculty->title_en)->toBe('')
        ->and($faculty->isPublished())->toBeFalse()
        ->and($audio->programs->pluck('code')->all())->toBe(['M253'])
        ->and($audio->prerequisites->pluck('code')->all())->toBe(['610211401'])
        ->and($problems)->toContain('NOPE1')->toContain('elective')->toContain('XX9');

    // The admin list filters by requirement type and by program.
    $this->get(route('lms.admin.index', ['type' => 'faculty']))->assertOk()->assertSee('610011301')->assertDontSee('610211401');
    $this->get(route('lms.admin.index', ['program' => Program::where('code', 'M253')->value('id')]))->assertOk()->assertSee('610211401');
    $this->get(route('lms.admin.index', ['program' => Program::where('code', '6101')->value('id')]))->assertOk()->assertDontSee('610211401');

    // A second import updates, and keeps a status the admin has set.
    $faculty->update(['status' => 'published']);
    $this->post(route('lms.admin.import.courses'), ['file' => planCsv($csv)]);
    expect(Course::count())->toBe(6)->and($faculty->fresh()->isPublished())->toBeTrue();
});

it('saves the requirement type, programs, credit hours and prerequisites from the course form', function () {
    $film = Program::create(['code' => '6101', 'name_en' => 'Digital Filmmaking', 'name_ar' => '', 'qualification' => 'diploma_2']);
    $audio = Program::create(['code' => 'M253', 'name_en' => 'Audio Production', 'name_ar' => '', 'qualification' => 'diploma_2']);
    $english = Course::create(['code' => '020000992', 'title_en' => 'English 99', 'title_ar' => '']);
    $this->actingAs($this->admin);

    $this->post(route('lms.admin.store'), [
        'code' => '600021201', 'title_en' => 'Applied English', 'requirement' => 'university', 'credit_hours' => 3,
        'program_ids' => [$film->id, $audio->id], 'prerequisite_codes' => '020000992 MISSING1', 'status' => 'draft',
    ])->assertSessionHasErrors('prerequisite_codes');

    $this->post(route('lms.admin.store'), [
        'code' => '600021201', 'title_en' => 'Applied English', 'requirement' => 'university', 'credit_hours' => 3,
        'program_ids' => [$film->id, $audio->id], 'prerequisite_codes' => '020000992', 'status' => 'draft',
    ])->assertSessionHasNoErrors();

    $course = Course::where('code', '600021201')->firstOrFail();
    expect($course->requirement)->toBe('university')
        ->and($course->programs)->toHaveCount(2)
        ->and($course->prerequisites->first()->is($english))->toBeTrue();

    $this->get(route('lms.admin.course', $course))->assertOk()->assertSee('020000992');
    $this->post(route('lms.admin.store'), ['code' => 'X1', 'requirement' => 'program', 'status' => 'draft'])->assertSessionHasErrors(['title_en', 'title_ar']);
    $this->post(route('lms.admin.store'), ['code' => 'X1', 'title_en' => 'X', 'requirement' => 'elective', 'status' => 'draft'])->assertSessionHasErrors('requirement');

    // A new intake keeps the type, programs and prerequisites.
    $intake = \App\Models\Lms\Intake::create(['program_id' => $film->id, 'code' => 'F1026', 'starts_on' => '2026-10-01']);
    $this->post(route('lms.course.duplicate', $course), ['code' => '600021201-f26', 'intake_id' => $intake->id, 'title_en' => 'Applied English', 'title_ar' => 'الإنجليزية التطبيقية', 'parts' => ['lessons']])->assertRedirect();
    $copy = Course::where('code', '600021201-F26')->firstOrFail();
    expect($copy->requirement)->toBe('university')->and($copy->programs)->toHaveCount(2)->and($copy->prerequisites)->toHaveCount(1);
});

it('imports a student list with only email and full_name, using the program chosen on the form', function () {
    $film = Program::create(['code' => '6101', 'name_en' => 'Digital Filmmaking', 'name_ar' => '', 'qualification' => 'diploma_2']);
    $csv = "email,full_name\nfilmmaking.student1@example.com,Hala Zoubi\nfilmmaking.student2@example.com,Kareem Saleh\n";

    $this->actingAs($this->admin)->post(route('lms.admin.import.students'), ['file' => planCsv($csv), 'program_id' => $film->id])->assertSessionHas('import');

    $hala = User::where('email', 'filmmaking.student1@example.com')->firstOrFail();
    expect($hala->name)->toBe('Hala Zoubi')
        ->and($hala->lms_program_id)->toBe($film->id)
        ->and($hala->student_number)->toBeNull()
        ->and(session('import')['created'])->toBe(2);
});

it('finds a program by code, by name, or by name and level', function () {
    $audio = Program::create(['code' => 'M253', 'qualification' => 'diploma_1', 'name_en' => 'Audio', 'name_ar' => 'صوت']);

    expect(Program::findForImport('M253')?->id)->toBe($audio->id)
        ->and(Program::findForImport('Audio')?->id)->toBe($audio->id)
        ->and(Program::findForImport('صوت (Diploma 1)')?->id)->toBe($audio->id)
        ->and(Program::findForImport('Audio (BA)'))->toBeNull()
        ->and(Program::findForImport('Games'))->toBeNull();
});
