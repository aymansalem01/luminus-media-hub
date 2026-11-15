<?php

namespace App\Models\Lms;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property CarbonInterface $started_at
 * @property CarbonInterface|null $submitted_at
 * @property array<string, string>|null $answers
 * @property array<string, float>|null $manual_scores
 * @property float|null $score
 */
class QuizAttempt extends Model
{
    protected $table = 'lms_quiz_attempts';

    protected $fillable = ['quiz_id', 'student_id', 'started_at', 'submitted_at', 'answers', 'manual_scores', 'score', 'max_score'];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime', 'submitted_at' => 'datetime',
            'answers' => 'array', 'manual_scores' => 'array', 'score' => 'float', 'max_score' => 'float',
        ];
    }

    public function isSubmitted(): bool
    {
        return $this->submitted_at !== null;
    }

    /** When the time runs out, or null when the quiz has no limit. */
    public function deadline(): ?CarbonInterface
    {
        $minutes = $this->quiz->time_limit_minutes;

        return $minutes ? $this->started_at->addMinutes($minutes) : null;
    }

    /**
     * Work out the score on the server from the stored answers:
     * choice questions against the answer key, written ones from the
     * instructor's points.
     */
    public function recalculate(): void
    {
        $questions = $this->quiz->questions;
        $answers = $this->answers ?? [];
        $manual = $this->manual_scores ?? [];
        $score = 0.0;

        foreach ($questions as $question) {
            $key = (string) $question->id;
            if ($question->isAutoGraded()) {
                if (($answers[$key] ?? null) !== null && $answers[$key] === $question->correct_answer) {
                    $score += $question->points;
                }
            } else {
                $score += min((float) ($manual[$key] ?? 0), $question->points);
            }
        }

        $this->forceFill(['score' => round($score, 2), 'max_score' => $this->quiz->totalPoints()])->save();
    }

    /** Written answers that an instructor has not marked yet. */
    public function pendingManualCount(): int
    {
        $answers = $this->answers ?? [];
        $manual = $this->manual_scores ?? [];

        return $this->quiz->questions
            ->filter(fn (QuizQuestion $q) => ! $q->isAutoGraded() && filled($answers[(string) $q->id] ?? null) && ! array_key_exists((string) $q->id, $manual))
            ->count();
    }

    /** @return BelongsTo<Quiz, $this> */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /** @return BelongsTo<User, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
