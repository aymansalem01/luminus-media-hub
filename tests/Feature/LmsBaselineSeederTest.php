<?php

use App\Models\Lms\Course;
use App\Models\Lms\Program;
use Database\Seeders\LmsBaselineSeeder;

it('seeds the baseline LMS courses with their study plan links', function () {
    $this->seed(LmsBaselineSeeder::class);

    expect(Course::count())->toBe(4)
        ->and(Program::where('code', '6101')->firstOrFail()->name_en)->toBe('Film Production');

    $filmLanguage = Course::where('code', '610111401')->firstOrFail();
    $cinematography = Course::where('code', '610111402')->firstOrFail();

    expect($cinematography->prerequisites->pluck('code')->all())->toBe(['610111401'])
        ->and($cinematography->programs->pluck('code')->all())->toBe(['6101'])
        ->and($filmLanguage->status)->toBe(Course::STATUS_PUBLISHED)
        ->and(Course::where('code', 'FILM101')->firstOrFail()->lessons()->count())->toBe(2);
});

it('keeps existing course edits and does not duplicate rows when seeded twice', function () {
    $this->seed(LmsBaselineSeeder::class);

    $intro = Course::where('code', 'FILM101')->firstOrFail();
    $intro->update(['title_en' => 'My Edited Title']);
    $intro->lessons()->first()->topics()->first()->update(['body_en' => 'My edited body']);

    $this->seed(LmsBaselineSeeder::class);

    expect(Course::count())->toBe(4)
        ->and($intro->fresh()->title_en)->toBe('My Edited Title')
        ->and($intro->fresh()->lessons()->first()->topics()->first()->body_en)->toBe('My edited body');
});

it('includes the baseline LMS courses in the default database seeder', function () {
    $this->seed();

    expect(Course::where('code', 'FILM101')->exists())->toBeTrue()
        ->and(Course::where('code', '610111401')->exists())->toBeTrue();
});
