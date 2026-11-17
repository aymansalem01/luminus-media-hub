<?php

use App\Models\Lms\Course;
use App\Models\Lms\GradeEntry;
use App\Models\Lms\Submission;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->instructor = User::factory()->instructor()->create();
    $this->student = User::factory()->schoolStudent()->create();

    // A full course from last year's intake.
    $this->course = Course::create(['code' => 'FILM101', 'intake' => 'Fall 2025', 'title_en' => 'Intro to Film', 'title_ar' => 'مقدمة في السينما', 'description_en' => 'About film.', 'status' => 'published']);
    $this->course->instructors()->attach($this->instructor);
    $this->course->students()->attach($this->student);

    $lesson = $this->course->lessons()->create(['title_en' => 'The Shot', 'title_ar' => 'The Shot', 'position' => 1]);
    Storage::disk('local')->put('lms/topics/handout.pdf', '%PDF-1.4 handout');
    $lesson->topics()->create(['type' => 'file', 'title_en' => 'Handout', 'title_ar' => 'Handout', 'file_path' => 'lms/topics/handout.pdf', 'file_name' => 'handout.pdf', 'file_mime' => 'application/pdf']);

    $this->rubric = $this->course->rubrics()->create(['title' => 'Film rubric', 'levels' => [['id' => 'l1', 'title' => 'Good', 'points' => 10]],
        'criteria' => [['id' => 'c1', 'title' => 'Story', 'description' => null, 'cells' => [['level_id' => 'l1', 'points' => 10, 'description' => null]]]]]);

    $this->assignment = $this->course->assignments()->create(['title' => 'Short film', 'instructions' => 'Make one.', 'max_score' => 50, 'rubric_id' => $this->rubric->id, 'due_at' => now()->subMonth(), 'status' => 'published'])->fresh();
    $this->assignment->gradeItem->update(['weight_percent' => 40]);

    $this->quiz = $this->course->quizzes()->create(['title' => 'Shots quiz', 'time_limit_minutes' => 10, 'max_attempts' => 2, 'due_at' => now()->subMonth(), 'status' => 'published'])->fresh();
    $this->quiz->questions()->create(['text' => 'Widest?', 'type' => 'multiple_choice', 'points' => 4, 'options' => [['id' => 'o1', 'text' => 'A'], ['id' => 'o2', 'text' => 'B']], 'correct_answer' => 'o2']);
    $this->quiz->syncGradeItemMaximum();
    $this->quiz->gradeItem->update(['weight_percent' => 20]);
    $this->course->gradeItems()->create(['name' => 'Final exam', 'max_score' => 100, 'weight_percent' => 40, 'linked_type' => 'manual', 'position' => 9]);

    // Last year's people and their work.
    Submission::create(['assignment_id' => $this->assignment->id, 'student_id' => $this->student->id, 'text' => 'mine', 'submitted_at' => now()]);
    GradeEntry::create(['grade_item_id' => $this->assignment->grade_item_id, 'student_id' => $this->student->id, 'score' => 45, 'released_at' => now()]);
    $this->quiz->attempts()->create(['student_id' => $this->student->id, 'started_at' => now(), 'submitted_at' => now(), 'score' => 4]);
    $this->course->liveSessions()->create(['title' => 'Old class', 'starts_at' => now()->subMonth(), 'meeting_url' => 'https://meet.example.com/x']);

    $program = \App\Models\Lms\Program::create(['code' => '6101', 'intake_prefix' => 'F', 'qualification' => 'diploma_2', 'name_en' => 'Digital Filmmaking', 'name_ar' => '']);
    $this->intake = \App\Models\Lms\Intake::create(['program_id' => $program->id, 'code' => 'F1026', 'starts_on' => '2026-10-01']);
    $this->input = ['code' => 'film101-f26', 'intake_id' => $this->intake->id, 'title_ar' => 'مقدمة في السينما', 'title_en' => 'Intro to Film', 'parts' => ['lessons', 'rubrics', 'assignments', 'quizzes', 'grades']];
});

it('copies a course for a new intake with its material but none of last year\'s people or work', function () {
    $this->actingAs($this->instructor)->post(route('lms.course.duplicate', $this->course), $this->input)->assertRedirect();

    $copy = Course::where('code', 'FILM101-F26')->firstOrFail();
    expect($copy->intake)->toBe('F1026')
        ->and($copy->intake_id)->toBe($this->intake->id)
        ->and($copy->subject_id)->toBe($this->course->id)
        ->and($copy->status)->toBe('draft')
        ->and($copy->copied_from_id)->toBe($this->course->id)
        ->and($copy->description_en)->toBe('About film.')
        ->and($copy->isTaughtBy($this->instructor))->toBeTrue()
        ->and($copy->students()->count())->toBe(0)
        ->and($copy->liveSessions()->count())->toBe(0);

    // Lessons, with their own copy of each file.
    $topic = $copy->lessons()->firstOrFail()->topics()->firstOrFail();
    expect($copy->lessons()->pluck('title_en')->all())->toBe(['The Shot'])->and($topic->file_path)->not->toBe('lms/topics/handout.pdf');
    Storage::disk('local')->assertExists($topic->file_path);

    // Assignment: same brief and rubric, no due date, draft, no submissions.
    $assignment = $copy->assignments()->firstOrFail();
    expect($assignment->title)->toBe('Short film')->and($assignment->instructions)->toBe('Make one.')
        ->and($assignment->due_at)->toBeNull()->and($assignment->status)->toBe('draft')
        ->and($assignment->rubric_id)->toBe($copy->rubrics()->firstOrFail()->id)->not->toBe($this->rubric->id)
        ->and($assignment->submissions()->count())->toBe(0);

    // Quiz: same questions and answer key, no attempts.
    $quiz = $copy->quizzes()->with('questions')->firstOrFail();
    expect($quiz->time_limit_minutes)->toBe(10)->and($quiz->due_at)->toBeNull()->and($quiz->status)->toBe('draft')
        ->and($quiz->questions)->toHaveCount(1)
        ->and($quiz->questions[0]->correct_answer)->toBe('o2')
        ->and($quiz->attempts()->count())->toBe(0);

    // Grade setup: the same three items and weights, and not one grade.
    $items = $copy->gradeItems()->get()->keyBy('name');
    expect($items)->toHaveCount(3)
        ->and($items['Short film']->weight_percent)->toEqual(40)->and($items['Short film']->max_score)->toEqual(50)
        ->and($items['Shots quiz']->weight_percent)->toEqual(20)->and($items['Shots quiz']->max_score)->toEqual(4)
        ->and($items['Final exam']->weight_percent)->toEqual(40)
        ->and(GradeEntry::whereIn('grade_item_id', $items->pluck('id'))->count())->toBe(0);

    // The original is untouched.
    expect($this->course->fresh()->intake)->toBe('Fall 2025')
        ->and($this->course->students()->count())->toBe(1)
        ->and(GradeEntry::where('grade_item_id', $this->assignment->grade_item_id)->count())->toBe(1);
});

it('names the copy with the intake code and the subject code when no code is typed', function () {
    $this->actingAs($this->instructor)->post(route('lms.course.duplicate', $this->course), ['code' => ''] + $this->input)->assertRedirect();
    expect(Course::where('code', 'F1026-FILM101')->exists())->toBeTrue();

    // A copy of a copy is still a run of the same subject.
    $copy = Course::where('code', 'F1026-FILM101')->first();
    $intake = \App\Models\Lms\Intake::create(['program_id' => $this->intake->program_id, 'code' => 'F0227', 'starts_on' => '2027-02-01']);
    $this->post(route('lms.course.duplicate', $copy), ['code' => '', 'intake_id' => $intake->id] + $this->input)->assertRedirect();
    expect(Course::where('code', 'F0227-FILM101')->first()->subject_id)->toBe($this->course->id);
});

it('copies only the parts that were ticked', function () {
    $this->actingAs($this->instructor)->post(route('lms.course.duplicate', $this->course), ['parts' => ['lessons', 'assignments']] + $this->input)->assertRedirect();

    $copy = Course::where('code', 'FILM101-F26')->firstOrFail();
    expect($copy->lessons()->count())->toBe(1)
        ->and($copy->rubrics()->count())->toBe(0)
        ->and($copy->quizzes()->count())->toBe(0)
        ->and($copy->assignments()->firstOrFail()->rubric_id)->toBeNull()
        ->and($copy->gradeItems()->pluck('name')->all())->toBe(['Short film'])
        ->and($copy->gradeItems()->first()->weight_percent)->toEqual(0);
});

it('needs a new code and an intake, and is only for the course\'s instructors and admins', function () {
    $this->actingAs($this->instructor);
    $this->post(route('lms.course.duplicate', $this->course), ['code' => 'FILM101'] + $this->input)->assertSessionHasErrors('code');
    $this->post(route('lms.course.duplicate', $this->course), ['intake_id' => ''] + $this->input)->assertSessionHasErrors('intake_id');
    $this->post(route('lms.course.duplicate', $this->course), ['parts' => ['students']] + $this->input)->assertSessionHasErrors('parts.0');

    $this->actingAs($this->student)->post(route('lms.course.duplicate', $this->course), $this->input)->assertForbidden();
    $this->actingAs(User::factory()->instructor()->create())->post(route('lms.course.duplicate', $this->course), $this->input)->assertForbidden();
    expect(Course::count())->toBe(1);

    $this->actingAs(User::factory()->admin()->create())->post(route('lms.course.duplicate', $this->course), $this->input)->assertRedirect();
    expect(Course::count())->toBe(2);
});

it('shows the intake and the copy form in both languages', function () {
    foreach (['ar', 'en'] as $locale) {
        $this->actingAs($this->instructor)->withSession(['locale' => $locale]);
        $this->get(route('lms.course.admin', $this->course))->assertOk()->assertSee(route('lms.course.duplicate', $this->course))->assertSee('F1026-FILM101');
        $this->get(route('lms.courses'))->assertOk()->assertSee('Fall 2025');
        $this->get(route('lms.course', $this->course))->assertOk()->assertSee('Fall 2025');
    }
    $this->actingAs(User::factory()->admin()->create())->get(route('lms.admin.course', $this->course))->assertOk()->assertSee('name="intake_id"', false)->assertSee('name="semester_id"', false);
});
