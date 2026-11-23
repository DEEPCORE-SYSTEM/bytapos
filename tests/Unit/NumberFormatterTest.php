<?php

namespace Tests\Unit;

use App\Support\NumberFormatter;
use PHPUnit\Framework\TestCase;

class NumberFormatterTest extends TestCase
{
    public function test_numbers_can_be_formatted_without_booting_laravel(): void
    {
        $formatter = new NumberFormatter;
        $this->assertSame(12345.67, $formatter->parse('12 345,67', ' ', ','));
        $this->assertSame('12 345,670 €', $formatter->format(12345.67, 3, ' ', ',', '€', 'after'));
        $this->assertSame('$ 12,346', $formatter->format(12345.67, 0, ',', '.', '$'));
        $this->assertSame('0.00', $formatter->format(0, 2, ',', '.'));
    }
}
