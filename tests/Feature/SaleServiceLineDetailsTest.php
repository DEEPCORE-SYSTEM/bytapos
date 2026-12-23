<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\TransactionServiceLine;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

class SaleServiceLineDetailsTest extends TestCase
{
    public function test_service_only_sale_shows_its_line_without_product_or_stock(): void
    {
        session(['currency' => ['symbol' => 'S/.', 'decimal_separator' => '.', 'thousand_separator' => ',']]);
        $sale = new Transaction(['type' => 'sell']);
        $sale->setRelation('sell_lines', new Collection());
        $sale->setRelation('service_line', new TransactionServiceLine([
            'quantity' => 1, 'unit_price' => 100, 'unit_price_inc_tax' => 100, 'item_tax' => 0,
        ]));

        $html = view('sale_pos.partials.sale_line_details', [
            'sell' => $sale, 'pos_settings' => [], 'taxes' => [],
            'is_warranty_enabled' => false, 'enabled_modules' => [],
        ])->render();

        $this->assertStringContainsString(TransactionServiceLine::DESCRIPTION, $html);
        $this->assertStringContainsString('100.00', $html);
        $this->assertStringContainsString('<td>1</td>', $html);
    }
    public function test_custom_description_is_escaped_and_blank_description_defaults_to_service(): void
    {
        $sale = new Transaction(['type' => 'sell']);
        $sale->setRelation('sell_lines', new Collection());
        $line = new TransactionServiceLine([
            'description' => 'Cambio de pantalla <prueba>',
            'quantity' => 1, 'unit_price' => 100, 'unit_price_inc_tax' => 100, 'item_tax' => 0,
        ]);
        $sale->setRelation('service_line', $line);
        session(['currency' => ['symbol' => 'S/.', 'decimal_separator' => '.', 'thousand_separator' => ',']]);
        $html = view('sale_pos.partials.sale_line_details', [
            'sell' => $sale, 'pos_settings' => [], 'taxes' => [],
            'is_warranty_enabled' => false, 'enabled_modules' => [],
        ])->render();
        $this->assertStringContainsString('Cambio de pantalla &lt;prueba&gt;', $html);
        $line->description = '   ';
        $this->assertSame('Servicio', $line->description);
        $line->description = null;
        $this->assertSame('Servicio', $line->description);
    }
}
