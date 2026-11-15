<?php

namespace App\Support;

use App\Models\Lms\GradeEntry;
use App\Models\Lms\GradeItem;
use Illuminate\Support\Collection;

/**
 * Weighted course totals, calculated the same way everywhere.
 */
class Gradebook
{
    /**
     * A student's standing from the entries given: each item counts
     * score ÷ max × weight. Items without a score are left out, so the
     * percent is "of the work graded so far".
     *
     * @param  Collection<int, GradeItem>  $items
     * @param  Collection<int, GradeEntry>  $entries  keyed by grade_item_id
     * @return array{percent: float|null, weight_graded: float}
     */
    public static function standing(Collection $items, Collection $entries): array
    {
        $earned = 0.0;
        $weightGraded = 0.0;

        foreach ($items as $item) {
            $entry = $entries->get($item->id);
            if (! $entry || $entry->score === null || $item->max_score <= 0 || $item->weight_percent <= 0) {
                continue;
            }
            $earned += min($entry->score / $item->max_score, 1) * $item->weight_percent;
            $weightGraded += $item->weight_percent;
        }

        return [
            'percent' => $weightGraded > 0 ? round($earned / $weightGraded * 100, 1) : null,
            'weight_graded' => round($weightGraded, 2),
        ];
    }
}
