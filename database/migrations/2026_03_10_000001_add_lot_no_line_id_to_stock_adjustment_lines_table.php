<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddLotNoLineIdToStockAdjustmentLinesTable extends Migration
{
    public function up()
    {
        Schema::table('stock_adjustment_lines', function (Blueprint $table) {
            $table->integer('lot_no_line_id')->nullable()->after('removed_purchase_line');
        });
    }

    public function down()
    {
        Schema::table('stock_adjustment_lines', function (Blueprint $table) {
        });
    }
}
