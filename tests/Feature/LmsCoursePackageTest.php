<?php

use App\Models\Lms\Course;
use App\Models\Lms\Topic;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->instructor = User::factory()->instructor()->create();
    $this->student = User::factory()->schoolStudent()->create();
    $this->source = Course::create(['code' => 'SRC1', 'title_en' => 'Source', 'title_ar' => 'المصدر', 'status' => 'published']);
    $this->target = Course::create(['code' => 'TGT1', 'title_en' => 'Target', 'title_ar' => 'الهدف', 'status' => 'published']);
    foreach ([$this->source, $this->target] as $course) {
        $course->instructors()->attach($this->instructor);
        $course->students()->attach($this->student);
    }

    // A course with every kind of item.
    $shot = $this->source->lessons()->create(['title_en' => 'اللقطة', 'title_ar' => 'اللقطة', 'position' => 1]);
    $shot->topics()->create(['type' => 'page', 'title_en' => 'Shot sizes', 'title_ar' => 'Shot sizes', 'body_en' => "# Sizes\n\n**Wide** and close.", 'body_ar' => "# Sizes\n\n**Wide** and close.", 'position' => 1]);
    Storage::disk('local')->put('lms/topics/original.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
    $shot->topics()->create(['type' => 'file', 'title_en' => 'Handout', 'title_ar' => 'Handout', 'file_path' => 'lms/topics/original.pdf', 'file_name' => 'ورقة العمل.pdf', 'file_mime' => 'application/pdf', 'position' => 2]);
    $shot->topics()->create(['type' => 'video', 'title_en' => 'Watch', 'title_ar' => 'Watch', 'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'position' => 3]);
    $this->source->lessons()->create(['title_en' => 'Lighting', 'title_ar' => 'Lighting', 'position' => 2]);
});

/** Build a zip on disk and wrap it as an upload. */
function zipUpload(array $files): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'pkg').'.zip';
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    foreach ($files as $name => $content) {
        $zip->addFromString($name, $content);
    }
    $zip->close();

    return new UploadedFile($path, 'package.zip', 'application/zip', null, true);
}

it('exports a Brightspace-style zip and imports it back exactly', function () {
    $response = $this->actingAs($this->instructor)->get(route('lms.content.export', $this->source))->assertOk();
    $zipPath = $response->baseResponse->getFile()->getPathname();

    $zip = new ZipArchive;
    $zip->open($zipPath);
    $manifest = $zip->getFromName('imsmanifest.xml');
    expect($manifest)->toContain('d2l_2p0:material_type="contentmodule"')->toContain('<title>اللقطة</title>')->toContain('contentlink')
        ->and($zip->locateName('luminus-content.json'))->not->toBeFalse()
        ->and($zip->getFromName('lesson_001/002_ورقة العمل.pdf'))->toStartWith('%PDF')
        ->and($zip->getFromName('lesson_001/001_shot-sizes.html'))->toContain('<strong>Wide</strong>');
    $zip->close();

    $upload = new UploadedFile($zipPath, 'export.zip', 'application/zip', null, true);
    $this->post(route('lms.content.import', $this->target), ['package' => $upload])->assertSessionHasNoErrors()->assertSessionHas('success');

    $lessons = $this->target->lessons()->with('topics')->get();
    expect($lessons->pluck('title_ar')->all())->toBe(['اللقطة', 'Lighting']);

    [$page, $file, $video] = $lessons[0]->topics->all();
    expect($page->type)->toBe('page')->and($page->body_ar)->toBe("# Sizes\n\n**Wide** and close.")
        ->and($file->type)->toBe('file')->and($file->file_name)->toBe('ورقة العمل.pdf')->and($file->file_mime)->toBe('application/pdf')
        ->and($file->file_path)->not->toBe('lms/topics/original.pdf')
        ->and($video->type)->toBe('video')->and($video->video_url)->toBe('https://www.youtube.com/watch?v=dQw4w9WgXcQ');
    Storage::disk('local')->assertExists($file->file_path);

    // Importing adds after what is already there; it never replaces.
    $this->post(route('lms.content.import', $this->target), ['package' => new UploadedFile($zipPath, 'export.zip', 'application/zip', null, true)]);
    expect($this->target->lessons()->count())->toBe(4);
});

it('imports a package made by Brightspace from its manifest', function () {
    $manifest = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<manifest identifier="D2L_1" xmlns="http://www.imsglobal.org/xsd/imscp_v1p1" xmlns:d2l_2p0="http://desire2learn.com/xsd/d2lcp_v2p0">
  <organizations default="d2l_org">
    <organization identifier="d2l_org">
      <item identifier="m1" d2l_2p0:material_type="contentmodule">
        <title>Camera Basics</title>
        <item identifier="t1" identifierref="r1"><title>Reading</title></item>
        <item identifier="t2" identifierref="r2"><title>Slides</title></item>
        <item identifier="t3" identifierref="r3"><title>Watch this</title></item>
        <item identifier="t4" identifierref="r4"><title>Missing file</title></item>
        <item identifier="t5" identifierref="r5"><title>Script</title></item>
        <item identifier="m2" d2l_2p0:material_type="contentmodule">
          <title>Lenses</title>
          <item identifier="t6" identifierref="r6"><title>Focal length</title></item>
        </item>
      </item>
    </organization>
  </organizations>
  <resources>
    <resource identifier="r1" type="webcontent" d2l_2p0:material_type="content" href="Camera%20Basics/reading.html" />
    <resource identifier="r2" type="webcontent" d2l_2p0:material_type="content" href="Camera Basics\slides.PDF" />
    <resource identifier="r3" type="webcontent" d2l_2p0:material_type="contentlink" href="https://vimeo.com/123456789" />
    <resource identifier="r4" type="webcontent" d2l_2p0:material_type="content" href="Camera Basics/gone.pdf" />
    <resource identifier="r5" type="webcontent" d2l_2p0:material_type="content" href="Camera Basics/run.php" />
    <resource identifier="r6" type="webcontent" d2l_2p0:material_type="content" href="" />
  </resources>
</manifest>
XML;

    $this->actingAs($this->instructor)->post(route('lms.content.import', $this->target), ['package' => zipUpload([
        'imsmanifest.xml' => $manifest,
        'Camera Basics/reading.html' => '<html><head><style>p{}</style><script>alert(1)</script></head><body><h1>Exposure</h1><p>Light &amp; time.</p><ul><li>ISO</li></ul></body></html>',
        'Camera Basics/slides.pdf' => "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF",
        'Camera Basics/run.php' => '<?php echo 1;',
    ])])->assertSessionHasNoErrors();

    $lessons = $this->target->lessons()->with('topics')->get();
    expect($lessons->pluck('title_en')->all())->toBe(['Camera Basics', 'Camera Basics › Lenses']);

    $topics = $lessons[0]->topics->keyBy('title_en');
    expect($topics->keys()->all())->toBe(['Reading', 'Slides', 'Watch this'])
        ->and($topics['Reading']->type)->toBe('page')
        ->and($topics['Reading']->body_en)->toContain('# Exposure')->toContain('Light & time.')->toContain('- ISO')->not->toContain('alert')
        ->and($topics['Slides']->type)->toBe('file')->and($topics['Slides']->file_mime)->toBe('application/pdf')
        ->and($topics['Watch this']->type)->toBe('video')
        ->and($lessons[1]->topics->first()->title_en)->toBe('Focal length')
        ->and(session('skipped'))->toBe(['Missing file', 'Script']);
});

it('refuses unsafe or unrelated packages and leaves nothing behind', function () {
    $this->actingAs($this->instructor);
    $import = fn ($upload) => $this->post(route('lms.content.import', $this->target), ['package' => $upload]);

    $import(UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'))->assertSessionHasErrors('package');
    $import(zipUpload(['readme.txt' => 'hello']))->assertSessionHasErrors('package');
    $import(zipUpload(['imsmanifest.xml' => '<?xml version="1.0"?><!DOCTYPE m [<!ENTITY x SYSTEM "file:///c:/windows/win.ini">]><manifest><organizations><organization><item><title>&x;</title></item></organization></organizations></manifest>']))->assertSessionHasErrors('package');

    // A path that tries to climb out of the package is never followed.
    $traversal = '<manifest><organizations><organization><item identifier="m"><title>L</title><item identifierref="r"><title>Escape</title></item></item></organization></organizations><resources><resource identifier="r" href="../../.env"/></resources></manifest>';
    $import(zipUpload(['imsmanifest.xml' => $traversal]))->assertSessionHasNoErrors();
    expect($this->target->lessons()->count())->toBe(1)->and(Topic::whereIn('lesson_id', $this->target->lessons()->pluck('id'))->count())->toBe(0);

    // A file with a safe name but script contents is rejected by its real type.
    $disguised = json_encode(['version' => 1, 'lessons' => [['title' => 'L', 'topics' => [['type' => 'image', 'title' => 'Pic', 'file' => 'a/pic.png', 'file_name' => 'pic.png']]]]]);
    $import(zipUpload(['luminus-content.json' => $disguised, 'a/pic.png' => '<?php system($_GET["c"]);']))->assertSessionHasNoErrors();
    expect(Topic::where('title_en', 'Pic')->exists())->toBeFalse();
    expect(collect(Storage::disk('local')->allFiles('lms/topics'))->reject(fn ($file) => $file === 'lms/topics/original.pdf')->all())->toBe([]);
});

it('copies lessons, with their own copies of the files, from a course the person teaches', function () {
    $this->actingAs($this->instructor)->post(route('lms.content.copy', $this->target), ['from' => $this->source->id])->assertSessionHasNoErrors();

    $copied = $this->target->lessons()->with('topics')->get();
    $file = $copied[0]->topics->firstWhere('type', 'file');
    expect($copied->pluck('title_ar')->all())->toBe(['اللقطة', 'Lighting'])
        ->and($copied[0]->topics)->toHaveCount(3)
        ->and($file->file_path)->not->toBe('lms/topics/original.pdf');
    Storage::disk('local')->assertExists($file->file_path);
    Storage::disk('local')->assertExists('lms/topics/original.pdf');

    // Not from a course the person does not teach.
    $private = Course::create(['code' => 'PRV1', 'title_en' => 'Private', 'title_ar' => 'خاص', 'status' => 'published']);
    $private->lessons()->create(['title_en' => 'Secret', 'title_ar' => 'سرّي']);
    $this->post(route('lms.content.copy', $this->target), ['from' => $private->id])->assertForbidden();
    expect($this->target->lessons()->where('title_en', 'Secret')->exists())->toBeFalse();
});

it('keeps export, import and copy away from students', function () {
    $this->actingAs($this->student);
    $this->get(route('lms.content.export', $this->source))->assertForbidden();
    $this->post(route('lms.content.import', $this->target), ['package' => zipUpload(['imsmanifest.xml' => '<manifest/>'])])->assertForbidden();
    $this->post(route('lms.content.copy', $this->target), ['from' => $this->source->id])->assertForbidden();
    $this->get(route('lms.course.admin', $this->source))->assertForbidden();
    $this->get(route('lms.course.content', $this->source))->assertOk()->assertDontSee(route('lms.course.admin', $this->source));

    // The course's instructor and an administrator both get Course Admin.
    $this->actingAs($this->instructor)->get(route('lms.course.admin', $this->source))->assertOk()
        ->assertSee(route('lms.content.export', $this->source))->assertDontSee(route('lms.admin.course', $this->source));
    $this->actingAs(User::factory()->admin()->create())->get(route('lms.course.admin', $this->source))->assertOk()
        ->assertSee(route('lms.content.export', $this->source))->assertSee(route('lms.admin.course', $this->source));
    $this->actingAs(User::factory()->instructor()->create())->get(route('lms.course.admin', $this->source))->assertForbidden();
    $this->actingAs($this->instructor)->get(route('lms.course.content', $this->source))->assertOk()->assertSee(route('lms.course.admin', $this->source));
    $this->get(route('lms.lesson', [$this->source, $this->source->lessons()->first()]))->assertOk()->assertSee('name="title"', false);
});
