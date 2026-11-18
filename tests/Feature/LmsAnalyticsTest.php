<?php

use App\Models\Lms\Course;
use App\Models\Lms\Intake;
use App\Models\Lms\Program;
use App\Models\Lms\Semester;
use App\Models\User;

it('shows admins the college at a glance, and nobody else', function () {
    $film = Program::create(['code' => '6101', 'qualification' => 'diploma_2', 'name_en' => 'Digital Filmmaking', 'name_ar' => '']);
    $intake = Intake::create(['program_id' => $film->id, 'code' => 'F1026', 'starts_on' => '2026-10-01']);
    $semester = Semester::create(['code' => '20261', 'type' => 'first', 'academic_year' => '2026/2027', 'starts_on' => now()->subWeek(), 'ends_on' => now()->addWeeks(15)]);
    $students = User::factory()->schoolStudent()->count(3)->create(['lms_program_id' => $film->id, 'lms_intake_id' => $intake->id]);
    User::factory()->schoolStudent()->create();
    $course = Course::create(['code' => 'F1026-610111401', 'title_en' => 'Film Language', 'title_ar' => '', 'intake_id' => $intake->id, 'semester_id' => $semester->id, 'status' => 'published']);
    $course->enrol($students->pluck('id'));

    $this->actingAs(User::factory()->admin()->create())->get(route('lms.analytics'))->assertOk()
        ->assertSee('Digital Filmmaking')->assertSee('F1026')->assertSee('F1026-610111401')->assertSee('20261')
        ->assertSee('75%'); // 3 of the 4 students are in the film program

    foreach (['ar', 'en'] as $locale) {
        $this->withSession(['locale' => $locale])->get(route('lms.analytics'))->assertOk();
    }

    $this->actingAs(User::factory()->instructor()->create())->get(route('lms.analytics'))->assertForbidden();
    $this->actingAs($students->first())->get(route('lms.analytics'))->assertForbidden();
});
