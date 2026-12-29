<?php

namespace Tests\Feature;

use App\Http\Controllers\ProductController;
use App\Utils\BarcodeSku;
use App\Utils\ProductUtil;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BarcodeSkuTest extends TestCase
{
    public function test_scan_preserves_payload(): void
    {
        foreach (BarcodeSku::PREFIXES as $prefix) {
            $this->assertSame("000-1/2\x1d10", BarcodeSku::normalize($prefix."000-1/2\x1d10\r"));
        }
        $this->assertSame(']X9ABC', BarcodeSku::normalize(']X9ABC'));
        $this->assertSame(']C1', BarcodeSku::normalize(']C1'));
    }

    public function test_search_and_duplicate_checks_are_scoped_to_business(): void
    {
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        DB::statement('CREATE TABLE products (id INTEGER PRIMARY KEY, business_id INTEGER, sku TEXT, name TEXT, type TEXT, unit_id INTEGER, is_inactive INTEGER DEFAULT 0, enable_stock INTEGER)');
        DB::statement('CREATE TABLE variations (id INTEGER PRIMARY KEY, product_id INTEGER, sub_sku TEXT, name TEXT, deleted_at TEXT, sell_price_inc_tax REAL)');
        DB::statement('CREATE TABLE units (id INTEGER PRIMARY KEY, short_name TEXT)');
        DB::statement('CREATE TABLE variation_location_details (variation_id INTEGER, qty_available REAL)');
        foreach ([1 => 'CTV260605102', 2 => ']C1CTV260605102'] as $id => $sku) {
            DB::table('products')->insert(['id' => $id, 'business_id' => $id, 'sku' => $sku, 'type' => 'single']);
            DB::table('variations')->insert(['id' => $id, 'product_id' => $id, 'sub_sku' => $sku]);
        }

        $util = app(ProductUtil::class);
        $controller = app(ProductController::class);
        $request = request();
        $request->setLaravelSession(app('session.store'));
        foreach ([1 => ']C1CTV260605102', 2 => 'CTV260605102'] as $business => $term) {
            foreach (['like', 'exact'] as $mode) {
                $rows = $util->filterProduct($business, $term, search_fields: ['sku', 'sub_sku'], search_type: $mode);
                $this->assertSame([$business], $rows->pluck('variation_id')->all());
            }
            $request->session()->put('user.business_id', $business);
            $request->merge(['sku' => $term, 'product_id' => null]);
            $this->assertFalse($controller->checkProductSku($request)->getData());
            $request->merge(['product_id' => $business]);
            $this->assertTrue($controller->checkProductSku($request)->getData());
        }
    }
}
