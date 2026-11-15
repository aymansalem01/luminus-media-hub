<?php

use App\Models\Lms\Course;
use App\Models\Lms\GradeEntry;
use App\Models\Lms\Quiz;
use App\Models\Lms\QuizAttempt;
use App\Models\User;

beforeEach(function () {
    $this->instructor = User::factory()->instructor()->create();
    $this->student = User::factory()->schoolStudent()->create();
    $this->other = User::factory()->schoolStudent()->create();
    $this->course = Course::create(['code' => 'Q100', 'title_en' => 'Film', 'title_ar' => 'سينما', 'status' => 'published']);
    $this->course->instructors()->attach($this->instructor);
    $this->course->students()->attach([$this->student->id, $this->other->id]);

    $this->quiz = $this->course->quizzes()->create(['title' => 'Shots quiz', 'max_attempts' => 2, 'status' => 'published'])->fresh();
    $this->mc = $this->quiz->questions()->create(['text' => 'Widest shot?', 'type' => 'multiple_choice', 'points' => 3,
        'options' => [['id' => 'o1', 'text' => 'Close-up'], ['id' => 'o2', 'text' => 'Wide']], 'correct_answer' => 'o2']);
    $this->tf = $this->quiz->questions()->create(['text' => 'A close-up shows detail.', 'type' => 'true_false', 'points' => 2,
        'options' => [['id' => 'true', 'text' => 'True'], ['id' => 'false', 'text' => 'False']], 'correct_answer' => 'true']);
    $this->essay = $this->quiz->questions()->create(['text' => 'Explain framing.', 'type' => 'long_answer', 'points' => 5]);
    $this->quiz->syncGradeItemMaximum();
});

function startAttempt($test, User $student): QuizAttempt
{
    $test->actingAs($student)->post(route('lms.quizzes.start', [$test->course, $test->quiz]))->assertRedirect();

    return QuizAttempt::where('student_id', $student->id)->latest('id')->firstOrFail();
}

it('gives every quiz a grade item whose maximum is the quiz total', function () {
    $item = $this->quiz->gradeItem;

    expect($item->linked_type)->toBe('quiz')->and($item->name)->toBe('Shots quiz')->and($item->max_score)->toBe(10.0);
});

it('never sends the answer key to a student', function () {
    $attempt = startAttempt($this, $this->student);

    $page = $this->get(route('lms.quizzes.take', [$this->course, $this->quiz, $attempt]))->assertOk()->getContent();
    expect($page)->not->toContain('correct_answer')->not->toContain('Correct answer');
    expect($this->mc->toArray())->not->toHaveKey('correct_answer');
});

it('scores on the server, ignores forged answers, and feeds the gradebook as a draft', function () {
    $attempt = startAttempt($this, $this->student);

    $this->post(route('lms.quizzes.submit', [$this->course, $this->quiz, $attempt]), ['answers' => [
        $this->mc->id => 'o2', $this->tf->id => 'not-an-option', $this->essay->id => 'Framing guides the eye.', 999 => 'x',
        'score' => '10',
    ]])->assertRedirect();

    $attempt->refresh();
    expect($attempt->score)->toBe(3.0)->and($attempt->max_score)->toBe(10.0)
        ->and($attempt->answers)->toHaveKeys([(string) $this->mc->id, (string) $this->essay->id])->not->toHaveKey((string) $this->tf->id);

    $entry = GradeEntry::where('grade_item_id', $this->quiz->grade_item_id)->where('student_id', $this->student->id)->firstOrFail();
    expect($entry->score)->toBe(3.0)->and($entry->isReleased())->toBeFalse();

    // The student cannot see the score before release.
    $this->get(route('lms.quizzes.attempt', [$this->course, $this->quiz, $attempt]))->assertOk()->assertDontSee('/ 10');
});

it('lets the instructor mark written answers and release, then the student sees the score', function () {
    $attempt = startAttempt($this, $this->student);
    $this->post(route('lms.quizzes.submit', [$this->course, $this->quiz, $attempt]), ['answers' => [$this->mc->id => 'o2', $this->tf->id => 'true', $this->essay->id => 'Text']]);

    $this->actingAs($this->instructor);
    $this->get(route('lms.quizzes.results', [$this->course, $this->quiz]))->assertOk();
    $this->get(route('lms.quizzes.attempt', [$this->course, $this->quiz, $attempt]))->assertOk()->assertSee('name="points['.$this->essay->id.']"', false);
    $this->post(route('lms.quizzes.mark', [$this->course, $this->quiz, $attempt]), ['points' => [$this->essay->id => 99, $this->mc->id => 50]])->assertSessionHasNoErrors();

    // Written answer capped at its 5 points; the choice question cannot be overridden.
    expect($attempt->fresh()->score)->toBe(10.0);

    $this->post(route('lms.quizzes.release', [$this->course, $this->quiz]));
    expect(GradeEntry::where('student_id', $this->student->id)->first()->isReleased())->toBeTrue();

    $this->actingAs($this->student)->get(route('lms.quizzes.attempt', [$this->course, $this->quiz, $attempt]))->assertSee('/ 10');
});

it('keeps the best attempt and enforces the attempt limit', function () {
    $first = startAttempt($this, $this->student);
    $this->post(route('lms.quizzes.submit', [$this->course, $this->quiz, $first]), ['answers' => [$this->mc->id => 'o2', $this->tf->id => 'true']]);
    $second = startAttempt($this, $this->student);
    $this->post(route('lms.quizzes.submit', [$this->course, $this->quiz, $second]), ['answers' => [$this->mc->id => 'o1']]);

    expect(GradeEntry::where('student_id', $this->student->id)->value('score'))->toBe(5.0);

    $this->post(route('lms.quizzes.start', [$this->course, $this->quiz]))->assertSessionHasErrors('quiz');
    expect(QuizAttempt::where('student_id', $this->student->id)->count())->toBe(2);

    // A submitted attempt cannot be submitted again.
    $this->post(route('lms.quizzes.submit', [$this->course, $this->quiz, $first]), ['answers' => [$this->mc->id => 'o1']]);
    expect($first->fresh()->score)->toBe(5.0);
});

it('reuses the open attempt instead of starting another', function () {
    $first = startAttempt($this, $this->student);
    $again = startAttempt($this, $this->student);

    expect($again->id)->toBe($first->id);
});

it('counts nothing when the time limit has passed', function () {
    $this->quiz->update(['time_limit_minutes' => 10]);
    $attempt = startAttempt($this, $this->student);
    $attempt->forceFill(['started_at' => now()->subMinutes(12)])->save();

    $this->post(route('lms.quizzes.submit', [$this->course, $this->quiz, $attempt]), ['answers' => [$this->mc->id => 'o2', $this->tf->id => 'true']]);

    expect($attempt->fresh()->score)->toBe(0.0)->and($attempt->fresh()->isSubmitted())->toBeTrue();
});

it('keeps students out of other people\'s attempts, drafts and the builder', function () {
    $attempt = startAttempt($this, $this->student);
    $draft = $this->course->quizzes()->create(['title' => 'Secret quiz', 'status' => 'draft']);

    $this->actingAs($this->other);
    $this->get(route('lms.quizzes.take', [$this->course, $this->quiz, $attempt]))->assertForbidden();
    $this->post(route('lms.quizzes.submit', [$this->course, $this->quiz, $attempt]), ['answers' => []])->assertForbidden();
    $this->get(route('lms.quizzes.attempt', [$this->course, $this->quiz, $attempt]))->assertForbidden();
    $this->get(route('lms.quiz', [$this->course, $draft]))->assertNotFound();
    $this->post(route('lms.quizzes.start', [$this->course, $draft]))->assertForbidden();
    $this->get(route('lms.quizzes', $this->course))->assertOk()->assertDontSee('Secret quiz');
    $this->get(route('lms.quizzes.edit', [$this->course, $this->quiz]))->assertForbidden();
    $this->get(route('lms.quizzes.results', [$this->course, $this->quiz]))->assertForbidden();
    $this->post(route('lms.quizzes.mark', [$this->course, $this->quiz, $attempt]), ['points' => [$this->essay->id => 5]])->assertForbidden();
    $this->post(route('lms.quizzes.release', [$this->course, $this->quiz]))->assertForbidden();
    $this->post(route('lms.quizzes.questions.store', [$this->course, $this->quiz]), ['text' => 'x', 'type' => 'long_answer', 'points' => 1])->assertForbidden();
});

it('lets an instructor build a quiz and locks questions once it has been taken', function () {
    $this->actingAs($this->instructor);
    $this->post(route('lms.quizzes.store', $this->course), ['title' => 'New quiz', 'max_attempts' => 1])->assertRedirect();
    $quiz = Quiz::where('title', 'New quiz')->firstOrFail();
    expect($quiz->status)->toBe('draft');

    $this->put(route('lms.quizzes.update', [$this->course, $quiz]), ['title' => 'New quiz', 'status' => 'published'])->assertSessionHasErrors('status');

    $this->post(route('lms.quizzes.questions.store', [$this->course, $quiz]), ['text' => 'Pick', 'type' => 'multiple_choice', 'points' => 2, 'options' => ['A', '', 'C'], 'correct' => '1'])->assertSessionHasErrors('options');
    $this->post(route('lms.quizzes.questions.store', [$this->course, $quiz]), ['text' => 'Pick', 'type' => 'multiple_choice', 'points' => 2, 'options' => ['A', '', 'C'], 'correct' => '2'])->assertSessionHasNoErrors();
    $this->post(route('lms.quizzes.questions.store', [$this->course, $quiz]), ['text' => 'TF', 'type' => 'true_false', 'points' => 1, 'correct' => 'false'])->assertSessionHasNoErrors();

    $question = $quiz->questions()->first();
    expect($question->correct_answer)->toBe('o3')->and($quiz->fresh()->gradeItem->max_score)->toBe(3.0);

    $this->put(route('lms.quizzes.update', [$this->course, $quiz]), ['title' => 'New quiz', 'status' => 'published'])->assertSessionHasNoErrors();
    $this->get(route('lms.quizzes.edit', [$this->course, $quiz]))->assertOk();

    $quiz->attempts()->create(['student_id' => $this->student->id, 'started_at' => now()]);
    $this->delete(route('lms.quizzes.questions.destroy', [$this->course, $quiz, $question]))->assertSessionHasErrors('text');
    expect($quiz->questions()->count())->toBe(2);
});

it('renders the quiz screens in Arabic and English', function () {
    $attempt = startAttempt($this, $this->student);

    foreach (['ar', 'en'] as $locale) {
        $this->actingAs($this->student)->withSession(['locale' => $locale]);
        $this->get(route('lms.quizzes', $this->course))->assertOk();
        $this->get(route('lms.quiz', [$this->course, $this->quiz]))->assertOk();
        $this->get(route('lms.quizzes.take', [$this->course, $this->quiz, $attempt]))->assertOk();

        $this->actingAs($this->instructor)->withSession(['locale' => $locale]);
        $this->get(route('lms.quizzes', $this->course))->assertOk();
        $this->get(route('lms.quizzes.create', $this->course))->assertOk();
        $this->get(route('lms.quizzes.edit', [$this->course, $this->quiz]))->assertOk();
        $this->get(route('lms.quizzes.results', [$this->course, $this->quiz]))->assertOk();
        $this->get(route('lms.grading', $this->course))->assertOk();
    }
});
