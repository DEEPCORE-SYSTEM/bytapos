<?php

namespace App\Utils;

final class BarcodeSku
{
    // Only identifiers supported by our scanner. Preserve GS separators and leading zeroes.
    public const PREFIXES = [']C0', ']C1', ']E0', ']E3', ']A0', ']A1', ']Q1', ']Q3', ']d1', ']d2'];

    public static function normalize(string $scan): string
    {
        $scan = trim($scan, " \t\r\n");
        if (strlen($scan) > 3 && in_array(substr($scan, 0, 3), self::PREFIXES, true)) {
            return substr($scan, 3);
        }

        return $scan;
    }

    public static function aliases(string $value): array
    {
        $sku = self::normalize($value);

        return [$sku, ...array_map(fn ($prefix) => $prefix.$sku, self::PREFIXES)];
    }

    // A plain term already matches historical prefixes through the partial search.
    public static function orWhereLike($query, string $column, string $term): void
    {
        $query->orWhere($column, 'like', '%'.$term.'%');
        if (self::normalize($term) !== $term) {
            $query->orWhereIn($column, self::aliases($term));
        }
    }
}
