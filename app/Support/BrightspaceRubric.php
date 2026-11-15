<?php

namespace App\Support;

use DOMDocument;
use DOMElement;

/**
 * Reads a rubric exported from Brightspace (D2L) as XML into the shape
 * the LMS stores.
 */
class BrightspaceRubric
{
    /**
     * @return array{title: string, levels: array<int, array<string, mixed>>, criteria: array<int, array<string, mixed>>, overall_levels: array<int, array<string, mixed>>}|null
     */
    public static function parse(string $xml): ?array
    {
        // No document types or entities: blocks external-entity and expansion attacks.
        if ($xml === '' || stripos($xml, '<!DOCTYPE') !== false || stripos($xml, '<!ENTITY') !== false) {
            return null;
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadXML($xml, LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $rubric = $loaded ? $document->getElementsByTagName('rubric')->item(0) : null;
        if (! $rubric instanceof DOMElement) {
            return null;
        }

        $sorted = fn (string $tag) => collect(iterator_to_array($document->getElementsByTagName($tag)))
            ->filter(fn ($node) => $node instanceof DOMElement)
            ->sortBy(fn (DOMElement $node) => (int) $node->getAttribute('sort_order'))->values();

        $levels = $sorted('level')
            ->filter(fn (DOMElement $level) => $level->getAttribute('level_id') !== '')
            ->map(fn (DOMElement $level) => [
                'source' => $level->getAttribute('level_id'),
                'title' => self::clean($level->getAttribute('name')) ?: 'Level',
            ])->unique('source')->values()->take(12);

        if ($levels->isEmpty()) {
            return null;
        }

        $levelIds = $levels->mapWithKeys(fn ($level, $index) => [$level['source'] => 'l'.($index + 1)]);

        $criteria = $sorted('criterion')->take(40)->values()->map(function (DOMElement $criterion, int $index) use ($levelIds) {
            $cells = [];
            foreach ($criterion->getElementsByTagName('cell') as $cell) {
                $levelId = $levelIds[$cell->getAttribute('level_id')] ?? null;
                if ($levelId) {
                    $cells[$levelId] = [
                        'level_id' => $levelId,
                        'points' => max(0, min(1000, (float) $cell->getAttribute('cell_value'))),
                        'description' => self::clean($cell->getElementsByTagName('description')->item(0)?->textContent ?? '') ?: null,
                    ];
                }
            }

            return [
                'id' => 'c'.($index + 1),
                'title' => self::clean($criterion->getAttribute('name')) ?: 'Criterion '.($index + 1),
                'description' => null,
                // Every level gets a cell, in level order.
                'cells' => $levelIds->values()->map(fn ($id) => $cells[$id] ?? ['level_id' => $id, 'points' => 0.0, 'description' => null])->all(),
            ];
        });

        if ($criteria->isEmpty()) {
            return null;
        }

        return [
            'title' => self::clean($rubric->getAttribute('name')) ?: 'Rubric',
            // A level's own points: the highest value any criterion gives it.
            'levels' => $levels->map(fn ($level, $index) => [
                'id' => 'l'.($index + 1),
                'title' => $level['title'],
                'points' => (float) $criteria->max(fn ($criterion) => $criterion['cells'][$index]['points']),
            ])->all(),
            'criteria' => $criteria->all(),
            'overall_levels' => $sorted('overall_level')->take(12)->map(fn (DOMElement $level) => [
                'name' => self::clean($level->getAttribute('name')) ?: 'Level',
                'range_start' => (float) $level->getAttribute('range_start_value'),
            ])->all(),
        ];
    }

    /** Plain text only: Brightspace stores descriptions as HTML. */
    private static function clean(string $text): string
    {
        return mb_substr(trim(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8')), 0, 500);
    }
}
