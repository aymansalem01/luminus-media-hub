<?php

namespace Database\Seeders;

use App\Enums\AccountType;
use App\Models\Lms\Course;
use App\Models\Lms\Program;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Local demo data for the LMS. Never run this on the live server.
 * The demo password comes from HUB_DEMO_PASSWORD in .env.
 */
class LmsDemoSeeder extends Seeder
{
    public function run(): void
    {
        abort_if(app()->isProduction(), 1, 'Demo data is for local use only.');

        $password = Hash::make((string) (env('HUB_DEMO_PASSWORD') ?: Str::random(40)));

        $make = function (string $email, string $name, AccountType $type, string $role) use ($password): User {
            $user = User::firstOrNew(['email' => $email]);
            $user->forceFill([
                'name' => $name, 'password' => $password, 'email_verified_at' => now(),
                'account_type' => $type, 'role_id' => Role::idFor($role), 'is_active' => true,
            ])->save();

            return $user;
        };

        $instructor = $make('demo.instructor@hub.test', 'رمزي الأمين', AccountType::Staff, Role::INSTRUCTOR);
        $student = $make('demo.lms.student@hub.test', 'سارة أحمد', AccountType::SchoolStudent, Role::STUDENT);
        $student->forceFill(['student_number' => $student->student_number ?? '20261001'])->save();

        $program = Program::firstOrCreate(['name_en' => 'Film Production'], ['name_ar' => 'الإنتاج السينمائي', 'qualification' => 'diploma_2']);
        $course = Course::updateOrCreate(['code' => 'FILM101'], [
            'requirement' => Course::REQUIREMENT_PROGRAM,
            'title_en' => 'Introduction to Film', 'title_ar' => 'مقدمة في السينما',
            'description_en' => 'The language of cinema: shots, framing, light and sound.',
            'description_ar' => 'لغة السينما: اللقطات والتأطير والإضاءة والصوت.',
            'status' => Course::STATUS_PUBLISHED,
        ]);
        $course->programs()->syncWithoutDetaching([$program->id]);
        $course->instructors()->syncWithoutDetaching([$instructor->id]);
        $course->students()->syncWithoutDetaching([$student->id]);

        if ($course->lessons()->doesntExist()) {
            $shot = $course->lessons()->create(['title_en' => 'The Shot', 'title_ar' => 'اللقطة', 'position' => 1]);
            $shot->topics()->create(['title_en' => 'Shot sizes', 'title_ar' => 'أحجام اللقطات', 'position' => 1,
                'body_en' => "Wide, medium and close-up.\nEach size tells the audience where to look.",
                'body_ar' => "اللقطة العامة والمتوسطة والقريبة.\nكل حجم يخبر المشاهد أين ينظر."]);
            $shot->topics()->create(['title_en' => 'Framing and composition', 'title_ar' => 'التأطير والتكوين', 'position' => 2,
                'body_en' => 'The rule of thirds, headroom and lead room.', 'body_ar' => 'قاعدة الأثلاث ومساحة الرأس ومساحة النظر.']);
            $course->lessons()->create(['title_en' => 'Lighting', 'title_ar' => 'الإضاءة', 'position' => 2]);

            $course->liveSessions()->create([
                'title' => 'مراجعة درس اللقطة', 'starts_at' => now()->addDays(2)->setTime(10, 0),
                'duration_minutes' => 60, 'meeting_url' => 'https://meet.google.com/demo-link', 'created_by' => $instructor->id,
            ]);
        }
    }
}
