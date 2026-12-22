<?php

namespace Tests\Feature;

use App\Http\Controllers\StockTransferController;
use App\Utils\ModuleUtil;
use App\Utils\ProductUtil;
use App\Utils\TransactionUtil;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

/**
 * La recepción de una transferencia debe mover el inventario una sola vez,
 * aunque la petición se repita, y una completada no puede retroceder.
 */
class StockTransferReceiveOnceTest extends TestCase
{
    private $productUtil;

    private $transactionUtil;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('transactions', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('business_id');
            $t->integer('location_id')->nullable();
            $t->string('type');
            $t->string('status')->nullable();
            $t->integer('transfer_parent_id')->nullable();
            $t->timestamps();
        });
        Schema::create('transaction_sell_lines', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('transaction_id');
            $t->integer('product_id');
            $t->integer('variation_id');
            $t->decimal('quantity', 22, 4);
            $t->timestamps();
        });
        Schema::create('purchase_lines', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('transaction_id');
            $t->integer('product_id');
            $t->integer('variation_id');
            $t->decimal('quantity', 22, 4);
            $t->timestamps();
        });
        Schema::create('products', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('business_id');
            $t->boolean('enable_stock')->default(true);
            $t->timestamps();
        });

        DB::table('products')->insert(['id' => 5, 'business_id' => 1, 'enable_stock' => 1]);
        $this->makeTransfer(1, 'in_transit', 'in_transit');

        $this->productUtil = Mockery::mock(ProductUtil::class);
        $this->transactionUtil = Mockery::mock(TransactionUtil::class);
    }

    private function makeTransfer(int $id, string $sellStatus, string $purchaseStatus): void
    {
        DB::table('transactions')->insert([
            ['id' => $id, 'business_id' => 1, 'location_id' => 1, 'type' => 'sell_transfer', 'status' => $sellStatus, 'transfer_parent_id' => null],
            ['id' => $id + 100, 'business_id' => 1, 'location_id' => 2, 'type' => 'purchase_transfer', 'status' => $purchaseStatus, 'transfer_parent_id' => $id],
        ]);
        DB::table('transaction_sell_lines')->insert(['transaction_id' => $id, 'product_id' => 5, 'variation_id' => 7, 'quantity' => 10]);
        DB::table('purchase_lines')->insert(['transaction_id' => $id + 100, 'product_id' => 5, 'variation_id' => 7, 'quantity' => 10]);
    }

    private function updateStatus(int $id, string $status): array
    {
        $controller = new StockTransferController($this->productUtil, $this->transactionUtil, Mockery::mock(ModuleUtil::class));
        $controller->user = new class
        {
            public function can($permission)
            {
                return true;
            }
        };

        $request = Request::create('/stock-transfers/update-status/'.$id, 'POST', ['status' => $status]);
        $request->setLaravelSession($session = $this->app['session.store']);
        $session->put('user.business_id', 1);
        $session->put('business.accounting_method', 'fifo');
        $this->app->instance('request', $request);

        return $controller->updateStatus($request, $id);
    }

    private function statuses(int $id): array
    {
        return [
            DB::table('transactions')->where('id', $id)->value('status'),
            DB::table('transactions')->where('id', $id + 100)->value('status'),
        ];
    }

    public function test_receiving_twice_moves_stock_only_once(): void
    {
        $this->productUtil->shouldReceive('decreaseProductQuantity')->once()->with(5, 7, 1, Mockery::any());
        $this->productUtil->shouldReceive('updateProductQuantity')->once()->with(2, 5, 7, Mockery::any(), 0, null, false);
        $this->productUtil->shouldReceive('adjustStockOverSelling')->once();
        $this->transactionUtil->shouldReceive('mapPurchaseSell')->once();

        $first = $this->updateStatus(1, 'completed');
        $this->assertSame(1, $first['success'], $first['msg']);
        $this->assertSame(['final', 'received'], $this->statuses(1));

        $second = $this->updateStatus(1, 'completed');
        $this->assertSame(1, $second['success']);
        $this->assertSame(__('lang_v1.stock_transfer_already_completed'), $second['msg']);
        $this->assertSame(['final', 'received'], $this->statuses(1));
    }

    public function test_completed_transfer_cannot_go_back(): void
    {
        $this->makeTransfer(2, 'final', 'received');
        $this->productUtil->shouldNotReceive('decreaseProductQuantity');
        $this->productUtil->shouldNotReceive('updateProductQuantity');

        foreach (['pending', 'in_transit'] as $status) {
            $out = $this->updateStatus(2, $status);
            $this->assertSame(0, $out['success']);
            $this->assertSame(['final', 'received'], $this->statuses(2));
        }
    }

    public function test_inconsistent_pair_is_not_received_again(): void
    {
        $this->makeTransfer(3, 'in_transit', 'received');
        $this->productUtil->shouldNotReceive('decreaseProductQuantity');
        $this->productUtil->shouldNotReceive('updateProductQuantity');

        $out = $this->updateStatus(3, 'completed');
        $this->assertSame(1, $out['success']);
        $this->assertSame(['in_transit', 'received'], $this->statuses(3));
    }

    public function test_pending_to_in_transit_does_not_move_stock(): void
    {
        $this->makeTransfer(4, 'pending', 'pending');
        $this->productUtil->shouldNotReceive('decreaseProductQuantity');
        $this->productUtil->shouldNotReceive('updateProductQuantity');

        $out = $this->updateStatus(4, 'in_transit');
        $this->assertSame(1, $out['success'], $out['msg']);
        $this->assertSame(['in_transit', 'in_transit'], $this->statuses(4));
    }

    public function test_other_business_transfer_is_not_found(): void
    {
        DB::table('transactions')->where('id', 1)->update(['business_id' => 2]);
        $this->productUtil->shouldNotReceive('decreaseProductQuantity');

        $out = $this->updateStatus(1, 'completed');
        $this->assertSame(0, $out['success']);
        $this->assertSame(['in_transit', 'in_transit'], $this->statuses(1));
    }
}
