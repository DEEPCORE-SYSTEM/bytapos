<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddQtyReturnedColumnToTransactionSellLinesPurchaseLinesTable extends Migration
{
    public function up()
    {
        Schema::table('transaction_sell_lines_purchase_lines', function (Blueprint $table) {
            $table->decimal('qty_returned', 22, 4)->default(0)->after('quantity');
        });
    }

    public function down() {}
}
