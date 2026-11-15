<?php

namespace App\Support;

/**
 * Reads an uploaded CSV with a header row into trimmed, keyed rows.
 */
class CsvReader
{
    public const MAX_ROWS = 2000;

    /**
     * @param  array<int, string>  $required  header names that must be present
     * @return array{rows: array<int, array<string, string>>, error: string|null} rows keyed by file line number
     */
    public static function read(string $path, array $required): array
    {
        $handle = fopen($path, 'r');
        if (! $handle) {
            return ['rows' => [], 'error' => __('The file could not be read.')];
        }

        $first = fgets($handle);
        // Excel adds a BOM; it may also use ";" as the separator.
        $first = preg_replace('/^\xEF\xBB\xBF/', '', (string) $first);
        $separator = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        $header = array_map(fn ($name) => strtolower(trim((string) $name)), str_getcsv($first, $separator, '"', ''));

        if ($missing = array_diff($required, $header)) {
            fclose($handle);

            return ['rows' => [], 'error' => __('Missing columns: :columns', ['columns' => implode(', ', $missing)])];
        }

        $rows = [];
        $line = 1;
        while (($cells = fgetcsv($handle, null, $separator, '"', '')) !== false) {
            $line++;
            if ($cells === [null] || trim(implode('', $cells)) === '') {
                continue;
            }
            if (count($rows) >= self::MAX_ROWS) {
                fclose($handle);

                return ['rows' => [], 'error' => __('The file has more than :max rows. Split it into smaller files.', ['max' => self::MAX_ROWS])];
            }

            $row = [];
            foreach ($header as $index => $name) {
                $value = trim((string) ($cells[$index] ?? ''));
                $row[$name] = mb_check_encoding($value, 'UTF-8') ? $value : '';
            }
            $rows[$line] = $row;
        }
        fclose($handle);

        return ['rows' => $rows, 'error' => null];
    }

    /**
     * Split a cell holding several values ("A;B" or "A|B" or "A B").
     *
     * @return array<int, string>
     */
    public static function list(string $cell): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[;|\s]+/', $cell) ?: [])));
    }
}
