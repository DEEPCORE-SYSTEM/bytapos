<?php

namespace App\Support;

/** Numeric presentation with explicit locale settings, independent of HTTP/session state. */
class NumberFormatter
{
    public function parse($value, string $thousandSeparator, string $decimalSeparator): float
    {
        $number = str_replace($thousandSeparator, '', $value);

        return (float) str_replace($decimalSeparator, '.', $number);
    }

    public function format(
        $value,
        int $precision,
        string $thousandSeparator,
        string $decimalSeparator,
        ?string $symbol = null,
        string $symbolPlacement = 'before'
    ): string {
        $formatted = number_format($value, $precision, $decimalSeparator, $thousandSeparator);

        if ($symbol === null) {
            return $formatted;
        }

        return $symbolPlacement === 'after'
            ? $formatted.' '.$symbol
            : $symbol.' '.$formatted;
    }
}
