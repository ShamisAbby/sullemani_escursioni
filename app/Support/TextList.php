<?php

namespace App\Support;

/**
 * Converts between "one item per line" textareas in the admin and JSON arrays in the database.
 */
class TextList
{
    public static function fromText(?string $text): array
    {
        return array_values(array_filter(array_map(
            fn ($line) => trim(preg_replace('/^[\-\*•\s]+/u', '', $line)),
            preg_split('/\r\n|\r|\n/', (string) $text) ?: []
        ), fn ($line) => $line !== ''));
    }

    public static function toText(?array $items): string
    {
        return implode("\n", $items ?? []);
    }
}
