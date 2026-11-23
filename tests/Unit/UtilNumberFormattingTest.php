<?php

namespace Tests\Unit;

use App\Utils\Util;
use Tests\TestCase;

class UtilNumberFormattingTest extends TestCase
{
    public function test_explicit_currency_overrides_session_and_preserves_negative_amounts(): void
    {
        session(['currency' => ['thousand_separator' => ',', 'decimal_separator' => '.']]);
        $currency = (object) ['thousand_separator' => '.', 'decimal_separator' => ',', 'currency_symbol' => '€', 'currency_symbol_placement' => 'after'];
        $util = new Util;
        $this->assertSame(-1234.5, $util->num_uf('-1.234,50', $currency));
        $this->assertSame('-1.234,50 €', $util->num_f(-1234.5, true, $currency));
    }

    public function test_session_currency_and_quantity_precision_are_used(): void
    {
        session(['currency' => ['thousand_separator' => ',', 'decimal_separator' => '.', 'symbol' => 'S/'], 'business.currency_symbol_placement' => 'before']);
        config(['constants.currency_precision' => 2, 'constants.quantity_precision' => 3]);
        $util = new Util;
        $this->assertSame(1234.5, $util->num_uf('1,234.50'));
        $this->assertSame('S/ 1,234.50', $util->num_f(1234.5, true));
        $this->assertSame('1.235', $util->num_f(1.2346, false, null, true));
        $this->assertSame('0.00', $util->num_f(0));
    }

    public function test_parsing_without_currency_keeps_existing_float_conversion(): void
    {
        session()->forget('currency');
        $util = new Util;
        $this->assertSame(12.5, $util->num_uf('12.5'));
        $this->assertSame(0.0, $util->num_uf(''));
    }
}
