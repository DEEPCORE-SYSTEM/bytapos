<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class RenamePurchaseLineIdInStockAdjustmentLinesTable extends Migration
{
    public function up()
    {
        DB::statement('ALTER TABLE stock_adjustment_lines CHANGE COLUMN purchase_line_id removed_purchase_line INT(11) DEFAULT NULL');
    }

    public function down()
    {
    }
}
