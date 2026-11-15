<?php

namespace App\Models\Lms;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One student's score for one grade item. Hidden from the student until released.
 *
 * @property float|null $score
 */
class GradeEntry extends Model
{
    protected $table = 'lms_grade_entries';

    protected $fillable = ['grade_item_id', 'student_id', 'score', 'feedback', 'rubric_selection', 'released_at', 'graded_by', 'graded_at'];

    protected function casts(): array
    {
        return ['score' => 'float', 'rubric_selection' => 'array', 'released_at' => 'datetime', 'graded_at' => 'datetime'];
    }

    public function isReleased(): bool
    {
        return $this->released_at !== null;
    }

    /** @return BelongsTo<GradeItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(GradeItem::class, 'grade_item_id');
    }

    /** @return BelongsTo<User, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
