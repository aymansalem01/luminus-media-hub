<?php

use App\Models\Lms\Course;
use App\Models\Lms\Program;
use App\Models\User;
use Illuminate\Http\UploadedFile;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

function levelCsv(string $content): UploadedFile
{
    return UploadedFile::fake()->createWithContent('import.csv', $content);
}

it('requires a qualification level and allows the same name at different levels', function () {
    $this->actingAs($this->admin);

    $this->post(route('lms.admin.programs.store'), ['name_en' => 'Film', 'name_ar' => 'سينما'])->assertSessionHasErrors('qualification');
    $this->post(route('lms.admin.programs.store'), ['qualification' => 'phd', 'name_en' => 'Film', 'name_ar' => 'سينما'])->assertSessionHasErrors('qualification');

    $this->post(route('lms.admin.programs.store'), ['qualification' => 'ba', 'name_en' => 'Film', 'name_ar' => 'سينما'])->assertSessionHasNoErrors();
    $this->post(route('lms.admin.programs.store'), ['qualification' => 'diploma_2', 'name_en' => 'Film', 'name_ar' => 'سينما'])->assertSessionHasNoErrors();
    $this->post(route('lms.admin.programs.store'), ['qualification' => 'ba', 'name_en' => 'Film', 'name_ar' => 'سينما'])->assertSessionHasErrors('name_en');

    expect(Program::count())->toBe(2);
    $this->get(route('lms.admin.programs'))->assertOk()->assertSee('Bachelor (BA)')->assertSee('Diploma (2 years)');
});

it('marks a course as a university requirement with no program', function () {
    $program = Program::create(['qualification' => 'ba', 'name_en' => 'Film', 'name_ar' => 'سينما']);
    $this->actingAs($this->admin)->post(route('lms.admin.store'), [
        'code' => 'uni101', 'title_en' => 'Arabic Language', 'title_ar' => 'اللغة العربية',
        'program_id' => $program->id, 'is_university_requirement' => '1', 'status' => 'published',
    ])->assertSessionHasNoErrors();

    $course = Course::where('code', 'UNI101')->firstOrFail();
    expect($course->is_university_requirement)->toBeTrue()->and($course->program_id)->toBeNull();

    $this->get(route('lms.admin.index', ['type' => 'university']))->assertOk()->assertSee('UNI101');
    $this->get(route('lms.admin.index', ['type' => 'program']))->assertOk()->assertDontSee('UNI101');

    // A new intake keeps it a university requirement.
    $this->post(route('lms.course.duplicate', $course), ['code' => 'uni101-f26', 'intake' => 'Fall 2026', 'title_en' => 'Arabic Language', 'title_ar' => 'اللغة العربية', 'parts' => ['lessons']])->assertRedirect();
    expect(Course::where('code', 'UNI101-F26')->firstOrFail()->is_university_requirement)->toBeTrue();
});

it('reads the level and university requirements from the courses CSV', function () {
    $ba = Program::create(['qualification' => 'ba', 'name_en' => 'Film', 'name_ar' => 'سينما']);
    $diploma = Program::create(['qualification' => 'diploma_2', 'name_en' => 'Film', 'name_ar' => 'سينما']);

    $csv = "subject_code,title_en,title_ar,program\n"
        ."FILM101,Intro,مقدمة,Film (BA)\n"
        ."FILM102,Basics,أساسيات,سينما (دبلوم (سنتان))\n"
        ."FILM103,Shoot,تصوير,Film - Diploma 2\n"
        ."UNI101,Arabic,العربية,University\n"
        ."FILM104,Edit,مونتاج,Film\n";
    $this->actingAs($this->admin)->post(route('lms.admin.import.courses'), ['file' => levelCsv($csv)]);

    expect(Course::where('code', 'FILM101')->first()->program_id)->toBe($ba->id)
        ->and(Course::where('code', 'FILM103')->first()->program_id)->toBe($diploma->id)
        ->and(Course::where('code', 'UNI101')->first()->is_university_requirement)->toBeTrue()
        ->and(Course::where('code', 'FILM104')->first()->program_id)->toBeNull()
        ->and(collect(session('import')['problems'])->join(' '))->toContain('Film (BA)');
});

it('finds a program by name alone when only one level has it', function () {
    $audio = Program::create(['qualification' => 'diploma_1', 'name_en' => 'Audio', 'name_ar' => 'صوت']);

    expect(Program::findForImport('Audio')?->id)->toBe($audio->id)
        ->and(Program::findForImport('صوت (Diploma 1)')?->id)->toBe($audio->id)
        ->and(Program::findForImport('Audio (BA)'))->toBeNull()
        ->and(Program::findForImport('Games'))->toBeNull();
});
