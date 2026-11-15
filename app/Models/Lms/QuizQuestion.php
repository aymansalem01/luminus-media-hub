<?php

namespace App\Models\Lms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $type
 * @property array<int, array{id: string, text: string}>|null $options
 * @property float $points
 */
class QuizQuestion extends Model
{
    public const TYPES = ['multiple_choice', 'true_false', 'short_answer', 'long_answer'];

    protected $table = 'lms_quiz_questions';

    protected $fillable = ['quiz_id', 'text', 'type', 'options', 'correct_answer', 'points', 'char_limit', 'position'];

    // The correct answer never leaves the server in a student's page.
    protected $hidden = ['correct_answer'];

    protected function casts(): array
    {
        return ['options' => 'array', 'points' => 'float', 'char_limit' => 'integer'];
    }

    /** Marked by the system; written answers need an instructor. */
    public function isAutoGraded(): bool
    {
        return in_array($this->type, ['multiple_choice', 'true_false'], true);
    }

    /** @return BelongsTo<Quiz, $this> */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }
}
