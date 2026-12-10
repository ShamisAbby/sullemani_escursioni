<?php

namespace App\Support;

/**
 * Group-size prices: the TOTAL price of a tour for a given number of people.
 *   [['people' => 2, 'total' => 2250.0], ['people' => 3, 'total' => 3300.0], …]
 *
 * In the admin they are typed one per line, e.g. "2 = 2250" or "3 persone: 3.300".
 */
class GroupPrices
{
    /**
     * @return array{0: array<int, array{people: int, total: float}>, 1: array<int, string>} rows and the lines that could not be read
     */
    public static function parse(?string $text): array
    {
        $rows = [];
        $invalid = [];

        foreach (preg_split('/\r\n|\r|\n/', (string) $text) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            // "<people> [persone|people|pax] (= or :) [€] <total>"
            if (! preg_match('/^(\d{1,3})\s*(?:persone|persona|people|person|pax|p\.?)?\s*[=:\-–]\s*[€$£]?\s*([\d.,\s]+)\s*(?:€|eur|usd|\$)?$/iu', $line, $m)) {
                $invalid[] = $line;

                continue;
            }
            $people = (int) $m[1];
            $total = static::number($m[2]);
            if ($people < 1 || $people > 500 || $total === null || $total <= 0 || $total > 10000000) {
                $invalid[] = $line;

                continue;
            }
            $rows[$people] = ['people' => $people, 'total' => $total];
        }

        ksort($rows);

        return [array_values($rows), $invalid];
    }

    /** "2.250", "2,250", "2250.50", "2.250,50" → float */
    protected static function number(string $value): ?float
    {
        $v = preg_replace('/\s+/', '', $value);
        if ($v === '') {
            return null;
        }
        if (preg_match('/^\d{1,3}([.,])\d{3}(\1\d{3})*$/', $v)) {           // thousands only: 2.250 / 2,250
            return (float) str_replace(['.', ','], '', $v);
        }
        if (preg_match('/^\d{1,3}(\.\d{3})+,\d{1,2}$/', $v)) {               // 2.250,50
            return (float) str_replace(['.', ','], ['', '.'], $v);
        }
        if (preg_match('/^\d{1,3}(,\d{3})+\.\d{1,2}$/', $v)) {               // 2,250.50
            return (float) str_replace(',', '', $v);
        }
        if (preg_match('/^\d+([.,]\d{1,2})?$/', $v)) {                       // 2250 / 2250,5
            return (float) str_replace(',', '.', $v);
        }

        return null;
    }

    public static function toText(?array $rows): string
    {
        return implode("\n", array_map(
            fn ($r) => $r['people'].' = '.rtrim(rtrim(number_format((float) $r['total'], 2, '.', ''), '0'), '.'),
            $rows ?? []
        ));
    }

    /** Total price for exactly this many people, or null when the table has no row for it. */
    public static function totalFor(?array $rows, int $people): ?float
    {
        foreach ($rows ?? [] as $r) {
            if ((int) $r['people'] === $people) {
                return (float) $r['total'];
            }
        }

        return null;
    }

    /** Lowest price per person in the table (for "da … a persona"). */
    public static function lowestPerPerson(?array $rows): ?float
    {
        $values = array_map(fn ($r) => (float) $r['total'] / max(1, (int) $r['people']), $rows ?? []);

        return $values ? round(min($values), 2) : null;
    }

    /** Rows with the price per person added, for display. */
    public static function table(?array $rows): array
    {
        return array_map(fn ($r) => [
            'people' => (int) $r['people'],
            'total' => (float) $r['total'],
            'per_person' => round((float) $r['total'] / max(1, (int) $r['people']), 2),
        ], $rows ?? []);
    }
}
