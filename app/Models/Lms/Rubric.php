<?php

namespace App\Models\Lms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A Brightspace-style points rubric: levels across the top (each with its
 * points), criteria down the side, and a description in every cell.
 * A cell keeps its own points so imported Brightspace rubrics with
 * custom points per criterion survive unchanged.
 *
 * @property array<int, array{id: string, title: string, points: float}> $levels
 * @property array<int, array{id: string, title: string, description: string|null, cells: array<int, array{level_id: string, points: float, description: string|null}>}> $criteria
 * @property array<int, array{name: string, range_start: float}>|null $overall_levels
 */
class Rubric extends Model
{
    protected $table = 'lms_rubrics';

    protected $fillable = ['course_id', 'created_by', 'title', 'description', 'levels', 'criteria', 'overall_levels'];

    protected function casts(): array
    {
        return ['levels' => 'array', 'criteria' => 'array', 'overall_levels' => 'array'];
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

    /**
     * The named band a points total falls in (Brightspace "overall levels").
     */
    public function overallLevelFor(float $points): ?string
    {
        $match = collect($this->overall_levels ?? [])->sortBy('range_start')->last(fn ($level) => $points >= $level['range_start']);

        return $match['name'] ?? null;
    }

    /** The same letter bands the grading panel shows. */
    public static function letter(float $percent): string
    {
        return match (true) {
            $percent >= 90 => 'A',
            $percent >= 80 => 'B',
            $percent >= 70 => 'C',
            $percent >= 60 => 'D',
            default => 'F',
        };
    }
}
