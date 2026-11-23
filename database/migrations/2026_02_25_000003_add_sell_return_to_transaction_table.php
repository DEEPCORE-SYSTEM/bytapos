<?php

use Illuminate\Database\Migrations\Migration;

class AddSellReturnToTransactionTable extends Migration
{
    public function up()
    {
        DB::statement("ALTER TABLE `transactions` CHANGE `type` `type` ENUM('purchase','sell','expense','stock_adjustment','sell_transfer','purchase_transfer','opening_stock','sell_return') DEFAULT NULL");
    }

    public function down()
    {
    }
}
