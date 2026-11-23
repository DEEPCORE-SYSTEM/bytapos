<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSubUnitIdToPurchaseLinesAndSellLines extends Migration
{
    public function up()
    {
        Schema::table('purchase_lines', function (Blueprint $table) {
            $table->integer('sub_unit_id')->nullable()->after('lot_number');
        });

        Schema::table('transaction_sell_lines', function (Blueprint $table) {
            $table->integer('sub_unit_id')->nullable()->after('parent_sell_line_id');
        });
    }

    public function down() {}
}
