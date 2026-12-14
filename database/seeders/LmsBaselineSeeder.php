<?php

namespace Database\Seeders;

use App\Models\Lms\Course;
use App\Models\Lms\Program;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * The LMS courses that must exist after a fresh install or a cleared database.
 *
 * Safe to run in production and safe to run more than once: existing rows are
 * left as they are, so local edits are not overwritten by a later db:seed.
 * Courses that were only ever created by hand cannot be recovered from here;
 * add their codes to this file before wiping a database that holds them.
 */
class LmsBaselineSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $film = Program::where('code', '6101')->first()
            ?? Program::where('name_en', 'Film Production')->first();

        if ($film === null) {
            $film = Program::create([
                'code' => '6101',
                'name_en' => 'Film Production',
                'name_ar' => 'الإنتاج السينمائي',
                'qualification' => 'diploma_2',
                'credit_hours' => 60,
            ]);
        } else {
            $film->forceFill(array_filter([
                'code' => $film->code ?: '6101',
                'name_en' => $film->name_en ?: 'Film Production',
                'name_ar' => $film->name_ar ?: 'الإنتاج السينمائي',
                'qualification' => $film->qualification ?: 'diploma_2',
                'credit_hours' => $film->credit_hours ?: 60,
            ]))->save();
        }

        $instructor = User::where('email', 'instructor@scm-academy.test')->first()
            ?? User::where('email', 'demo.instructor@hub.test')->first();
        $student = User::where('email', 'student@scm-academy.test')->first()
            ?? User::where('email', 'demo.lms.student@hub.test')->first();

        /** @var array<string, list<string>> $prerequisitesByCode */
        $prerequisitesByCode = [];

        $courses = [
            [
                'code' => '020000991',
                'title_en' => 'Arabic 99',
                'title_ar' => 'العربية 99',
                'requirement' => Course::REQUIREMENT_UNIVERSITY,
                'credit_hours' => 3,
                'status' => Course::STATUS_PUBLISHED,
                'programs' => [$film],
                'prerequisites' => [],
            ],
            [
                'code' => '610111401',
                'title_en' => 'Film Language',
                'title_ar' => 'لغة الفيلم',
                'requirement' => Course::REQUIREMENT_PROGRAM,
                'credit_hours' => 3,
                'status' => Course::STATUS_PUBLISHED,
                'programs' => [$film],
                'prerequisites' => [],
            ],
            [
                'code' => '610111402',
                'title_en' => 'Cinematography',
                'title_ar' => 'التصوير السينمائي',
                'description_en' => 'The camera as a storytelling tool: lenses, movement and light.',
                'description_ar' => 'الكاميرا كأداة سرد: العدسات والحركة والإضاءة.',
                'requirement' => Course::REQUIREMENT_PROGRAM,
                'credit_hours' => 3,
                'status' => Course::STATUS_PUBLISHED,
                'programs' => [$film],
                'prerequisites' => ['610111401'],
            ],
            [
                'code' => 'FILM101',
                'title_en' => 'Introduction to Film',
                'title_ar' => 'مقدمة في السينما',
                'description_en' => 'The language of cinema: shots, framing, light and sound.',
                'description_ar' => 'لغة السينما: اللقطات والتأطير والإضاءة والصوت.',
                'requirement' => Course::REQUIREMENT_PROGRAM,
                'credit_hours' => 3,
                'status' => Course::STATUS_PUBLISHED,
                'programs' => [$film],
                'prerequisites' => [],
            ],
        ];

        foreach ($courses as $data) {
            $programs = $data['programs'];
            $prerequisitesByCode[$data['code']] = $data['prerequisites'];
            unset($data['programs'], $data['prerequisites']);

            $course = Course::firstOrCreate(['code' => $data['code']], $data);

            foreach ($programs as $program) {
                $course->programs()->syncWithoutDetaching([$program->id]);
            }

            if ($instructor !== null) {
                $course->instructors()->syncWithoutDetaching([$instructor->id]);
            }
        }

        foreach ($prerequisitesByCode as $code => $codes) {
            if ($codes === []) {
                continue;
            }

            $course = Course::where('code', $code)->firstOrFail();
            $prerequisiteIds = Course::whereIn('code', $codes)->pluck('id')->all();
            $course->prerequisites()->syncWithoutDetaching($prerequisiteIds);
        }

        $intro = Course::where('code', 'FILM101')->firstOrFail();

        if ($intro->lessons()->doesntExist()) {
            $shot = $intro->lessons()->create(['title_en' => 'The Shot', 'title_ar' => 'اللقطة', 'position' => 1]);
            $shot->topics()->create([
                'title_en' => 'Shot sizes',
                'title_ar' => 'أحجام اللقطات',
                'body_en' => "Wide, medium and close-up.\nEach size tells the audience where to look.",
                'body_ar' => "اللقطة العامة والمتوسطة والقريبة.\nكل حجم يخبر المشاهد أين ينظر.",
                'position' => 1,
            ]);
            $shot->topics()->create([
                'title_en' => 'Framing and composition',
                'title_ar' => 'التأطير والتكوين',
                'body_en' => 'The rule of thirds, headroom and lead room.',
                'body_ar' => 'قاعدة الأثلاث ومساحة الرأس ومساحة النظر.',
                'position' => 2,
            ]);
            $intro->lessons()->create(['title_en' => 'Lighting', 'title_ar' => 'الإضاءة', 'position' => 2]);
        }

        if ($student !== null) {
            $intro->enrol([$student->id]);
        }
    }
}
