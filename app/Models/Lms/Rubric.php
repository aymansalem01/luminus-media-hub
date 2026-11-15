<?php

namespace App\Models\Lms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A grading rubric: criteria down the side, levels across the top,
 * and points in each cell.
 *
 * @property array<int, array{id: string, title: string}> $levels
 * @property array<int, array{id: string, title: string, cells: array<int, array{level_id: string, points: float, description: string|null}>}> $criteria
 */
class Rubric extends Model
{
    protected $table = 'lms_rubrics';

    protected $fillable = ['course_id', 'created_by', 'title', 'description', 'levels', 'criteria'];

    protected function casts(): array
    {
        return ['levels' => 'array', 'criteria' => 'array'];
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * The most points the rubric can give: the best cell of every criterion.
     */
    public function maxPoints(): float
    {
        return (float) collect($this->criteria)->sum(fn ($criterion) => collect($criterion['cells'])->max('points') ?? 0);
    }

    /**
     * Points for a set of picked levels ({criterion_id: level_id}).
     * Unknown ids are ignored, so a forged form cannot add points.
     *
     * @param  array<string, string>  $selection
     */
    public function pointsFor(array $selection): float
    {
        $total = 0.0;
        foreach ($this->criteria as $criterion) {
            $picked = $selection[$criterion['id']] ?? null;
            $cell = collect($criterion['cells'])->firstWhere('level_id', $picked);
            $total += (float) ($cell['points'] ?? 0);
        }

        return $total;
    }

    /**
     * Keep only real criterion → level pairs from submitted input.
     *
     * @param  array<mixed>  $input
     * @return array<string, string>
     */
    public function cleanSelection(array $input): array
    {
        $levelIds = collect($this->levels)->pluck('id')->all();
        $clean = [];
        foreach ($this->criteria as $criterion) {
            $picked = $input[$criterion['id']] ?? null;
            if (is_string($picked) && in_array($picked, $levelIds, true)) {
                $clean[$criterion['id']] = $picked;
            }
        }

        return $clean;
    }
}
