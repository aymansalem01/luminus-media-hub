<?php

use App\Models\Lms\PortfolioItem;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->student = User::factory()->schoolStudent()->create(['name' => 'Sara Ahmad', 'student_number' => '20261001']);
});

/** An upload made from a real file, so its type is read from its contents. */
function realUpload(string $name, string $contents): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'up');
    file_put_contents($path, $contents);

    return new UploadedFile($path, $name, null, null, true);
}

function png(): UploadedFile
{
    // A real 1×1 PNG, so the content check sees an image.
    return UploadedFile::fake()->createWithContent('still.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
}

it('lets a student add a file or a link, private or shared', function () {
    $this->actingAs($this->student);

    $this->post(route('lms.portfolio.store'), ['title' => 'Still frame', 'visibility' => 'shared', 'file' => png()])->assertSessionHasNoErrors();
    $this->post(route('lms.portfolio.store'), ['title' => 'My short film', 'visibility' => 'private', 'link_url' => 'https://www.youtube.com/watch?v=abc'])->assertSessionHasNoErrors();
    $this->post(route('lms.portfolio.store'), ['title' => 'Nothing', 'visibility' => 'shared'])->assertSessionHasErrors(['file', 'link_url']);
    $this->post(route('lms.portfolio.store'), ['title' => 'Plain http', 'visibility' => 'shared', 'link_url' => 'http://example.com'])->assertSessionHasErrors('link_url');
    // Real files (not fakes, which guess the type from the name): a PHP script
    // renamed to .png, and an SVG with a script in it, are both refused.
    $this->post(route('lms.portfolio.store'), ['title' => 'Bad', 'visibility' => 'shared', 'file' => realUpload('evil.png', '<?php echo 1;')])->assertSessionHasErrors('file');
    $this->post(route('lms.portfolio.store'), ['title' => 'Svg', 'visibility' => 'shared', 'file' => realUpload('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')])->assertSessionHasErrors('file');

    $image = PortfolioItem::where('title', 'Still frame')->firstOrFail();
    expect($image->kind)->toBe('image')->and($image->file_mime)->toBe('image/png')
        ->and(PortfolioItem::where('title', 'My short film')->first()->kind)->toBe('link');
    Storage::disk('local')->assertExists($image->file_path);

    $this->get(route('lms.portfolio.mine'))->assertOk()->assertSee('Still frame')->assertSee('My short film')->assertSee('youtube.com');
    $this->get(route('lms.portfolio.file', $image))->assertOk()->assertHeader('Content-Type', 'image/png');
});

it('shows others only the shared work, and keeps private files private', function () {
    $shared = PortfolioItem::forceCreate(['user_id' => $this->student->id, 'title' => 'Shared piece', 'kind' => 'link', 'link_url' => 'https://vimeo.com/1', 'visibility' => 'shared']);
    Storage::disk('local')->put('lms/portfolio/x.png', 'img');
    $private = PortfolioItem::forceCreate(['user_id' => $this->student->id, 'title' => 'Secret draft', 'kind' => 'image', 'file_path' => 'lms/portfolio/x.png', 'file_mime' => 'image/png', 'file_size' => 3, 'visibility' => 'private']);

    $lecturer = User::factory()->instructor()->create();
    $this->actingAs($lecturer)->get(route('lms.portfolio.show', $this->student))->assertOk()->assertSee('Shared piece')->assertDontSee('Secret draft')->assertSee('20261001');
    $this->get(route('lms.portfolio.file', $private))->assertNotFound();

    $classmate = User::factory()->schoolStudent()->create();
    $this->actingAs($classmate)->get(route('lms.portfolio.show', $this->student))->assertOk()->assertSee('Shared piece');
    // Nobody else can change or remove the work.
    $this->put(route('lms.portfolio.update', $shared), ['title' => 'Hacked', 'visibility' => 'shared'])->assertForbidden();
    $this->delete(route('lms.portfolio.destroy', $shared))->assertForbidden();

    // Outside the college: no access at all.
    $this->actingAs(User::factory()->buyer()->create())->get(route('lms.portfolio.show', $this->student))->assertForbidden();
    $this->actingAs(User::factory()->student()->create())->get(route('lms.portfolio.show', $this->student))->assertForbidden();
});

it('lets the owner edit and remove, deleting the file too', function () {
    $this->actingAs($this->student)->post(route('lms.portfolio.store'), ['title' => 'Frame', 'visibility' => 'private', 'file' => png()]);
    $item = PortfolioItem::firstOrFail();

    $this->put(route('lms.portfolio.update', $item), ['title' => 'Frame 2', 'visibility' => 'shared'])->assertSessionHasNoErrors();
    expect($item->fresh()->title)->toBe('Frame 2')->and($item->fresh()->isShared())->toBeTrue();

    $this->delete(route('lms.portfolio.destroy', $item))->assertSessionHasNoErrors();
    Storage::disk('local')->assertMissing($item->file_path);
    expect(PortfolioItem::count())->toBe(0);
});

it('stops at the portfolio file limit, and only students add work', function () {
    PortfolioItem::forceCreate(['user_id' => $this->student->id, 'title' => 'Big', 'kind' => 'video', 'file_size' => App\Http\Controllers\Lms\PortfolioController::MAX_TOTAL_BYTES, 'visibility' => 'private']);
    $this->actingAs($this->student)->post(route('lms.portfolio.store'), ['title' => 'One more', 'visibility' => 'shared', 'file' => png()])->assertSessionHasErrors('file');

    $this->actingAs(User::factory()->instructor()->create())->post(route('lms.portfolio.store'), ['title' => 'x', 'visibility' => 'shared', 'link_url' => 'https://example.com'])->assertForbidden();
});

it('renders the portfolio in Arabic and English', function () {
    PortfolioItem::forceCreate(['user_id' => $this->student->id, 'title' => 'عمل', 'kind' => 'link', 'link_url' => 'https://drive.google.com/x', 'visibility' => 'shared']);
    foreach (['ar', 'en'] as $locale) {
        $this->actingAs($this->student)->withSession(['locale' => $locale])->get(route('lms.portfolio.mine'))->assertOk()->assertSee('drive.google.com');
    }
});
