<?php

use App\Models\User;
use App\Support\Landing;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('shows the marketing home page in both languages with no trace of the old brand', function () {
    foreach (['en' => 'Five disciplines.', 'ar' => 'خمسة تخصّصات.'] as $locale => $text) {
        $this->withSession(['locale' => $locale])->get('/')->assertOk()
            ->assertSee($text)
            ->assertSee(route('tools.index'))
            ->assertDontSee('SAE');
    }
});

it('keeps both languages on exactly the same fields', function () {
    $defaults = Landing::defaults();

    expect(array_keys(Arr::dot($defaults['ar'])))->toBe(array_keys(Arr::dot($defaults['en'])));
});

it('lets only admins edit the home page', function () {
    $this->get(route('admin.landing.edit'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->instructor()->create())->get(route('admin.landing.edit'))->assertForbidden();
    $this->actingAs(User::factory()->schoolStudent()->create())->put(route('admin.landing.update'), [])->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())->get(route('admin.landing.edit'))->assertOk();
});

it('saves edited text per language, escapes it, and ignores unknown fields', function () {
    $this->actingAs(User::factory()->admin()->create())->put(route('admin.landing.update'), [
        'text' => [
            'en' => ['hero__title' => 'Make <b>films</b>.', 'not__a__field' => 'x'],
            'ar' => ['hero__title' => 'اصنع أفلامًا.'],
        ],
    ])->assertSessionHasNoErrors();

    expect(Landing::saved()['en'])->toBe(['hero.title' => 'Make <b>films</b>.']);

    auth()->logout();
    $this->withSession(['locale' => 'en'])->get('/')->assertSee('Make &lt;b&gt;films&lt;/b&gt;.', false)->assertSee('Get hired.');
    $this->withSession(['locale' => 'ar'])->get('/')->assertSee('اصنع أفلامًا.');
});

it('accepts images only, stores them under a random name, and serves them', function () {
    Storage::fake('local');
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->put(route('admin.landing.update'), [
        'images' => ['quote' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php')],
    ])->assertSessionHasErrors('images.quote');

    $this->actingAs($admin)->put(route('admin.landing.update'), [
        'images' => ['quote' => UploadedFile::fake()->image('../../portrait.jpg')],
    ])->assertSessionHasNoErrors();

    $file = Landing::saved()['images']['quote'];
    expect($file)->toMatch('/^[A-Za-z0-9]{40}\.jpg$/');
    Storage::disk('local')->assertExists('landing/'.$file);

    auth()->logout();
    $this->get(route('landing.media', ['file' => $file]))->assertOk();
    $this->get('/media/landing/'.str_repeat('a', 40).'.jpg')->assertNotFound();
});
