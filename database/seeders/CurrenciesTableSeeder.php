<?php

use App\Models\Currency;
use Illuminate\Database\Seeder;

class CurrenciesTableSeeder extends Seeder
{
    public function run()
    {
        // Keep the original IDs used by existing installations.
        foreach ([
            ['id' => 2, 'country' => 'Estados Unidos', 'currency' => 'Dólar estadounidense', 'code' => 'USD', 'symbol' => '$'],
            ['id' => 25, 'country' => 'China', 'currency' => 'Yuan chino', 'code' => 'CNY', 'symbol' => '¥'],
            ['id' => 94, 'country' => 'Perú', 'currency' => 'Sol peruano', 'code' => 'PEN', 'symbol' => 'S/'],
        ] as $currency) {
            Currency::query()->updateOrInsert(['id' => $currency['id']], $currency + [
                'thousand_separator' => ',',
                'decimal_separator' => '.',
            ]);
        }
    }
}
