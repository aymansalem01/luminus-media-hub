<?php

use App\Models\Lms\Assignment;
use App\Models\Lms\Course;
use App\Models\Lms\GradeEntry;
use App\Models\Lms\GradeItem;
use App\Models\Lms\Program;
use App\Models\Lms\Rubric;
use App\Models\Lms\Submission;
use App\Models\User;
use App\Support\Gradebook;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->instructor = User::factory()->instructor()->create();
    $this->student = User::factory()->schoolStudent()->create();
    $this->other = User::factory()->schoolStudent()->create();
    $this->course = Course::create(['code' => 'A100', 'title_en' => 'Film', 'title_ar' => 'سينما', 'status' => 'published']);
    $this->course->instructors()->attach($this->instructor);
    $this->course->students()->attach([$this->student->id, $this->other->id]);
});

function makeAssignment(Course $course, array $attributes = []): Assignment
{
    return $course->assignments()->create(array_merge(['title' => 'Short film', 'max_score' => 50, 'status' => 'published'], $attributes))->fresh();
}

function makeRubric(Course $course): Rubric
{
    return $course->rubrics()->create([
        'title' => 'Film rubric',
        'levels' => [['id' => 'l1', 'title' => 'Excellent'], ['id' => 'l2', 'title' => 'Good']],
        'criteria' => [
            ['id' => 'c1', 'title' => 'Story', 'cells' => [['level_id' => 'l1', 'points' => 10, 'description' => null], ['level_id' => 'l2', 'points' => 5, 'description' => null]]],
            ['id' => 'c2', 'title' => 'Camera', 'cells' => [['level_id' => 'l1', 'points' => 10, 'description' => null], ['level_id' => 'l2', 'points' => 6, 'description' => null]]],
        ],
    ]);
}

describe('assignment and gradebook link', function () {
    it('creates a grade item with every assignment and keeps it in step', function () {
        $this->actingAs($this->instructor)->post(route('lms.assignments.store', $this->course), [
            'title' => 'Essay', 'max_score' => 40, 'status' => 'published',
        ])->assertSessionHasNoErrors();

        $assignment = Assignment::firstOrFail();
        $item = $assignment->gradeItem;
        expect($item->name)->toBe('Essay')->and($item->max_score)->toBe(40.0)->and($item->linked_type)->toBe('assignment');

        $this->put(route('lms.assignments.update', [$this->course, $assignment]), ['title' => 'Essay 2', 'max_score' => 60, 'status' => 'published']);
        expect($item->fresh()->name)->toBe('Essay 2')->and($item->fresh()->max_score)->toBe(60.0);

        $this->delete(route('lms.assignments.destroy', [$this->course, $assignment]));
        expect(GradeItem::count())->toBe(0);
    });

    it('writes a graded submission into the gradebook, hidden until released', function () {
        $assignment = makeAssignment($this->course);
        $this->actingAs($this->student)->post(route('lms.assignments.submit', [$this->course, $assignment]), ['text' => 'My film plan'])->assertSessionHasNoErrors();
        $submission = Submission::firstOrFail();

        $this->actingAs($this->instructor)->post(route('lms.assignments.grade.save', [$this->course, $assignment, $submission]), [
            'score' => 42, 'feedback' => 'Strong framing', 'action' => 'save',
        ])->assertSessionHasNoErrors();

        $entry = GradeEntry::where('grade_item_id', $assignment->grade_item_id)->where('student_id', $this->student->id)->firstOrFail();
        expect($entry->score)->toBe(42.0)->and($entry->isReleased())->toBeFalse();

        // Draft: the student sees neither the score nor the feedback anywhere.
        $this->actingAs($this->student);
        $this->get(route('lms.assignment', [$this->course, $assignment]))->assertDontSee('Strong framing');
        $this->get(route('lms.grades', $this->course))->assertDontSee('Strong framing');

        $this->actingAs($this->instructor)->post(route('lms.assignments.grade.save', [$this->course, $assignment, $submission]), [
            'score' => 42, 'feedback' => 'Strong framing', 'action' => 'release',
        ]);

        $this->actingAs($this->student);
        $this->get(route('lms.assignment', [$this->course, $assignment]))->assertSee('Strong framing');
        $this->get(route('lms.grades', $this->course))->assertSee('Strong framing');
        $this->actingAs($this->instructor)->get(route('lms.grading', $this->course))->assertOk()->assertSee('value="42"', false);
    });

    it('scores from the rubric when no score is typed, and ignores forged levels', function () {
        $rubric = makeRubric($this->course);
        $assignment = makeAssignment($this->course, ['rubric_id' => $rubric->id, 'max_score' => 100]);
        $submission = Submission::create(['assignment_id' => $assignment->id, 'student_id' => $this->student->id, 'text' => 'x', 'submitted_at' => now()]);

        $this->actingAs($this->instructor)->post(route('lms.assignments.grade.save', [$this->course, $assignment, $submission]), [
            'rubric' => ['c1' => 'l1', 'c2' => 'l2', 'c9' => 'l1', 'c2x' => 'zz'], 'action' => 'save',
        ])->assertSessionHasNoErrors();

        $entry = GradeEntry::firstOrFail();
        // 10 + 6 of 20 rubric points, scaled to 100.
        expect($entry->score)->toBe(80.0)->and($entry->rubric_selection)->toBe(['c1' => 'l1', 'c2' => 'l2']);
    });

    it('refuses a score above the maximum', function () {
        $assignment = makeAssignment($this->course);
        $submission = Submission::create(['assignment_id' => $assignment->id, 'student_id' => $this->student->id, 'text' => 'x', 'submitted_at' => now()]);

        $this->actingAs($this->instructor)->post(route('lms.assignments.grade.save', [$this->course, $assignment, $submission]), ['score' => 51, 'action' => 'save'])
            ->assertSessionHasErrors('score');
    });
});

describe('students', function () {
    it('can submit and replace their work until the grade is released', function () {
        Storage::fake('local');
        $assignment = makeAssignment($this->course);
        $this->actingAs($this->student);

        $this->post(route('lms.assignments.submit', [$this->course, $assignment]), [])->assertSessionHasErrors('text');
        $this->post(route('lms.assignments.submit', [$this->course, $assignment]), ['file' => UploadedFile::fake()->create('x.php', 5, 'application/x-php')])->assertSessionHasErrors('file');
        $this->post(route('lms.assignments.submit', [$this->course, $assignment]), ['text' => 'v1', 'file' => UploadedFile::fake()->create('film.pdf', 50, 'application/pdf')])->assertSessionHasNoErrors();
        $this->post(route('lms.assignments.submit', [$this->course, $assignment]), ['text' => 'v2'])->assertSessionHasNoErrors();

        $submission = Submission::firstOrFail();
        expect(Submission::count())->toBe(1)->and($submission->text)->toBe('v2')->and($submission->file_path)->not->toBeNull();

        GradeEntry::create(['grade_item_id' => $assignment->grade_item_id, 'student_id' => $this->student->id, 'score' => 30, 'released_at' => now()]);
        $this->post(route('lms.assignments.submit', [$this->course, $assignment]), ['text' => 'v3'])->assertSessionHasErrors('text');
        expect($submission->fresh()->text)->toBe('v2');
    });

    it('cannot grade, create assignments, see drafts, or open the gradebook and rubrics', function () {
        $assignment = makeAssignment($this->course);
        $draft = makeAssignment($this->course, ['status' => 'draft', 'title' => 'Hidden one']);
        $mine = Submission::create(['assignment_id' => $assignment->id, 'student_id' => $this->student->id, 'text' => 'x', 'submitted_at' => now()]);

        $this->actingAs($this->student);
        $this->post(route('lms.assignments.store', $this->course), ['title' => 'X', 'max_score' => 10, 'status' => 'published'])->assertForbidden();
        $this->post(route('lms.assignments.grade.save', [$this->course, $assignment, $mine]), ['score' => 50, 'action' => 'release'])->assertForbidden();
        $this->get(route('lms.assignments.grade', [$this->course, $assignment, $mine]))->assertForbidden();
        $this->get(route('lms.grading', $this->course))->assertForbidden();
        $this->post(route('lms.grading.scores', $this->course), ['scores' => [$assignment->grade_item_id => [$this->student->id => 50]], 'action' => 'release'])->assertForbidden();
        $this->get(route('lms.rubrics', $this->course))->assertForbidden();
        $this->get(route('lms.assignment', [$this->course, $draft]))->assertNotFound();
        $this->get(route('lms.assignments', $this->course))->assertOk()->assertDontSee('Hidden one');

        expect(GradeEntry::count())->toBe(0);
    });

    it('cannot download another student\'s submission', function () {
        Storage::fake('local');
        $assignment = makeAssignment($this->course);
        $this->actingAs($this->student)->post(route('lms.assignments.submit', [$this->course, $assignment]), ['file' => UploadedFile::fake()->create('film.pdf', 50, 'application/pdf')]);
        $submission = Submission::firstOrFail();

        $this->actingAs($this->other)->get(route('lms.assignments.file', [$this->course, $assignment, $submission]))->assertForbidden();
        $this->actingAs($this->student)->get(route('lms.assignments.file', [$this->course, $assignment, $submission]))->assertOk();
        $this->actingAs($this->instructor)->get(route('lms.assignments.file', [$this->course, $assignment, $submission]))->assertOk();
    });
});

describe('gradebook', function () {
    it('weights items into a course grade', function () {
        $a = makeAssignment($this->course, ['max_score' => 50])->gradeItem;
        $b = $this->course->gradeItems()->create(['name' => 'Final', 'max_score' => 100, 'linked_type' => 'manual']);
        $a->update(['weight_percent' => 40]);
        $b->update(['weight_percent' => 60]);

        $entries = collect([
            new GradeEntry(['grade_item_id' => $a->id, 'score' => 25]),   // 50% of 40 = 20
            new GradeEntry(['grade_item_id' => $b->id, 'score' => 90]),   // 90% of 60 = 54
        ])->keyBy('grade_item_id');

        expect(Gradebook::standing($this->course->gradeItems()->get(), $entries))->toBe(['percent' => 74.0, 'weight_graded' => 100.0]);
        expect(Gradebook::standing($this->course->gradeItems()->get(), $entries->only($a->id))['percent'])->toBe(50.0);
    });

    it('saves weights, manual items and typed scores, only for this course and its students', function () {
        $assignment = makeAssignment($this->course);
        $outsider = User::factory()->schoolStudent()->create();
        $otherCourse = Course::create(['code' => 'B200', 'title_en' => 'B', 'title_ar' => 'ب', 'status' => 'published']);
        $foreignItem = $otherCourse->gradeItems()->create(['name' => 'Foreign', 'max_score' => 10, 'linked_type' => 'manual']);

        $this->actingAs($this->instructor);
        $this->post(route('lms.grading.items', $this->course), [
            'items' => [$assignment->grade_item_id => ['name' => 'Renamed', 'max_score' => 999, 'weight_percent' => 40]],
            'new' => ['name' => 'Final exam', 'max_score' => 100, 'weight_percent' => 60],
        ])->assertSessionHasNoErrors();

        $item = $assignment->gradeItem->fresh();
        $final = GradeItem::where('name', 'Final exam')->firstOrFail();
        expect($item->weight_percent)->toBe(40.0)->and($item->name)->toBe('Short film')->and($item->max_score)->toBe(50.0);

        $this->post(route('lms.grading.scores', $this->course), ['action' => 'save', 'scores' => [
            $final->id => [$this->student->id => 88, $outsider->id => 99],
            $foreignItem->id => [$this->student->id => 10],
            $item->id => [$this->student->id => 700],
        ]])->assertSessionHasNoErrors();

        expect(GradeEntry::where('student_id', $outsider->id)->exists())->toBeFalse()
            ->and(GradeEntry::where('grade_item_id', $foreignItem->id)->exists())->toBeFalse()
            ->and(GradeEntry::where('grade_item_id', $final->id)->where('student_id', $this->student->id)->value('score'))->toBe(88.0)
            ->and(GradeEntry::where('grade_item_id', $item->id)->value('score'))->toBe(50.0)
            ->and(GradeEntry::whereNotNull('released_at')->count())->toBe(0);

        $this->post(route('lms.grading.scores', $this->course), ['action' => 'release', 'scores' => []]);
        expect(GradeEntry::whereNull('released_at')->count())->toBe(0);

        $this->delete(route('lms.grading.items.destroy', [$this->course, $item]))->assertSessionHasErrors('items');
        $this->delete(route('lms.grading.items.destroy', [$this->course, $final]))->assertSessionHasNoErrors();
    });
});

describe('rubrics and programs', function () {
    it('builds a rubric from the grid, dropping empty rows and columns', function () {
        $this->actingAs($this->instructor)->post(route('lms.rubrics.store', $this->course), [
            'title' => 'R', 'levels' => ['Excellent', '', 'Fair', ''],
            'criteria' => [
                ['title' => 'Story', 'points' => [10, 7, 4, 0], 'desc' => ['Great', '', 'Weak', '']],
                ['title' => '', 'points' => [5, 5, 5, 5]],
                ['title' => 'Sound', 'points' => [8, 0, 3, 0]],
            ],
        ])->assertSessionHasNoErrors();

        $rubric = Rubric::firstOrFail();
        expect(collect($rubric->levels)->pluck('id')->all())->toBe(['l1', 'l3'])
            ->and(collect($rubric->criteria)->pluck('id')->all())->toBe(['c1', 'c3'])
            ->and($rubric->maxPoints())->toBe(18.0)
            ->and($rubric->pointsFor(['c1' => 'l3', 'c3' => 'l1']))->toBe(12.0);

        $this->get(route('lms.rubrics', $this->course))->assertOk()->assertSee('Story');
        $this->get(route('lms.rubrics.edit', [$this->course, $rubric]))->assertOk();
    });

    it('lets only admins manage programs', function () {
        $this->actingAs($this->instructor)->get(route('lms.admin.programs'))->assertForbidden();

        $this->actingAs($this->admin);
        $this->post(route('lms.admin.programs.store'), ['code' => 'film', 'name_en' => 'Film Production', 'name_ar' => 'الإنتاج السينمائي'])->assertSessionHasNoErrors();
        $program = Program::firstOrFail();
        expect($program->code)->toBe('FILM');

        $this->post(route('lms.admin.programs.store'), ['code' => 'FILM', 'name_en' => 'Dup', 'name_ar' => 'مكرر'])->assertSessionHasErrors('code');
        $this->put(route('lms.admin.programs.update', $program), ['code' => 'FLM', 'name_en' => 'Film', 'name_ar' => 'سينما'])->assertSessionHasNoErrors();
        $this->get(route('lms.admin.programs'))->assertOk()->assertSee('FLM');
        $this->delete(route('lms.admin.programs.destroy', $program));
        expect(Program::count())->toBe(0);
    });
});

it('renders every assessment screen for each role in Arabic and English', function () {
    $rubric = makeRubric($this->course);
    $assignment = makeAssignment($this->course, ['rubric_id' => $rubric->id, 'due_at' => now()->addWeek()]);
    $submission = Submission::create(['assignment_id' => $assignment->id, 'student_id' => $this->student->id, 'text' => 'x', 'submitted_at' => now()]);

    foreach (['ar', 'en'] as $locale) {
        $this->actingAs($this->instructor)->withSession(['locale' => $locale]);
        foreach ([
            route('lms.assignments', $this->course), route('lms.assignments.create', $this->course),
            route('lms.assignment', [$this->course, $assignment]), route('lms.assignments.edit', [$this->course, $assignment]),
            route('lms.assignments.grade', [$this->course, $assignment, $submission]),
            route('lms.rubrics', $this->course), route('lms.rubrics.create', $this->course),
            route('lms.grading', $this->course), route('lms.grading.queue'), route('lms.home'),
        ] as $url) {
            $this->get($url)->assertOk();
        }

        $this->actingAs($this->student)->withSession(['locale' => $locale]);
        foreach ([route('lms.assignments', $this->course), route('lms.assignment', [$this->course, $assignment]), route('lms.grades', $this->course), route('lms.assignments.mine'), route('lms.home')] as $url) {
            $this->get($url)->assertOk();
        }
    }
    $this->actingAs($this->admin)->get(route('lms.home'))->assertOk();
});
