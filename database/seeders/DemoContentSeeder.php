<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Sample courses for local design work. Not called by DatabaseSeeder.
 *
 * php artisan db:seed --class=DemoContentSeeder
 */
class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        $instructor = User::where('email', 'instructor@scm-academy.test')->first();
        $student = User::where('email', 'student@scm-academy.test')->first();

        $courses = [
            [
                'title_ar' => 'أساسيات الإخراج السينمائي', 'title_en' => 'Directing Fundamentals',
                'category' => 'filmmaking', 'format' => 'recorded', 'price_cents' => 12000,
                'description_ar' => 'من قراءة السيناريو إلى إدارة الممثلين وبناء اللقطة.',
                'description_en' => 'From script breakdown to working with actors and building the shot.',
                'modules' => [
                    ['قراءة السيناريو', 'Reading the Script', [
                        ['تفكيك المشهد', 'Breaking Down a Scene', "كل مشهد يحمل سؤالًا واحدًا: ماذا تريد الشخصية، وما الذي يمنعها؟\n\nابدأ بقراءة المشهد ثلاث مرات. في الأولى اقرأه كمشاهد. في الثانية حدّد الأفعال. في الثالثة ابحث عن لحظة التحوّل — النقطة التي لا تعود فيها الشخصية كما كانت.\n\nاكتب هذه اللحظة في سطر واحد. هذا السطر هو بوصلتك في موقع التصوير.", "Every scene carries one question: what does the character want, and what stands in the way?\n\nRead the scene three times. First as an audience. Second to mark the actions. Third to find the turn — the moment the character can no longer go back.\n\nWrite that moment in a single line. That line is your compass on set."],
                        ['النية والعائق', 'Intention and Obstacle', 'الدراما تولد من الاحتكاك بين ما تريده الشخصية وما يقف في طريقها.', null],
                    ]],
                    ['اللقطة', 'The Shot', [
                        ['حجم اللقطة والمعنى', 'Shot Size and Meaning', 'حجم اللقطة قرار سردي، لا قرار تقني.', 'Shot size is a story decision, not a technical one.'],
                        ['حركة الكاميرا', 'Camera Movement', 'تتحرّك الكاميرا حين يتغيّر شيء داخل المشهد.', null],
                        ['التغطية', 'Coverage', null, null],
                    ]],
                ],
            ],
            [
                'title_ar' => 'تصميم الصوت للأفلام القصيرة', 'title_en' => 'Sound Design for Short Film',
                'category' => 'audio', 'format' => 'live', 'price_cents' => 18000,
                'modules' => [['الاستماع', 'Listening', [['خريطة الصوت', 'The Sound Map', 'ابدأ بالصمت، ثم أضف ما يحتاجه المشهد فقط.', null]]]],
            ],
            [
                'title_ar' => 'الذكاء الاصطناعي في ما قبل الإنتاج', 'title_en' => 'AI in Pre-Production',
                'category' => 'ai', 'format' => 'recorded', 'price_cents' => 0,
                'modules' => [['الأدوات', 'Tools', [['لوحات القصة بالذكاء الاصطناعي', 'AI Storyboards', 'استخدم الذكاء الاصطناعي لتسريع التفكير، لا لاستبداله.', 'Use AI to speed up thinking, not to replace it.']]]],
            ],
            [
                'title_ar' => 'تصميم الشخصيات للألعاب', 'title_en' => 'Character Design for Games',
                'category' => 'games', 'format' => 'private', 'price_cents' => 25000,
                'modules' => [],
            ],
            [
                'title_ar' => 'هوية بصرية لمشروع إبداعي', 'title_en' => 'Visual Identity for Creative Projects',
                'category' => 'design', 'format' => 'recorded', 'price_cents' => 9500,
                'modules' => [],
            ],
        ];

        foreach ($courses as $data) {
            $modules = $data['modules'];
            unset($data['modules']);

            $course = Course::create($data + [
                'slug' => Course::generateSlug($data['title_en']),
                'instructor_id' => $instructor?->id,
                'currency' => 'USD',
                'status' => Course::STATUS_PUBLISHED,
            ]);

            foreach ($modules as $moduleIndex => [$moduleAr, $moduleEn, $lessons]) {
                $module = $course->modules()->create([
                    'title_ar' => $moduleAr,
                    'title_en' => $moduleEn,
                    'position' => $moduleIndex + 1,
                ]);

                foreach ($lessons as $lessonIndex => [$titleAr, $titleEn, $contentAr, $contentEn]) {
                    $module->lessons()->create([
                        'title_ar' => $titleAr,
                        'title_en' => $titleEn,
                        'content_ar' => $contentAr,
                        'content_en' => $contentEn,
                        'type' => Lesson::TYPE_TEXT,
                        'position' => $lessonIndex + 1,
                    ]);
                }
            }

            if ($student && in_array($course->category, ['filmmaking', 'ai'], true)) {
                Enrollment::firstOrCreate(['course_id' => $course->id, 'user_id' => $student->id]);
            }
        }

        // Give the student a little progress on the directing course.
        $directing = Course::where('category', 'filmmaking')->first();

        if ($student && $directing) {
            $directing->load('modules.lessons');
            $directing->allLessons()->take(1)->each(fn (Lesson $lesson) => LessonProgress::firstOrCreate(
                ['user_id' => $student->id, 'lesson_id' => $lesson->id],
                ['completed_at' => now()],
            ));
        }
    }
}
