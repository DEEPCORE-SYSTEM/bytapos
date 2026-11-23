<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddChangesForSrNumberInProductsAndSaleLinesTable extends Migration
{
    public function up()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('enable_sr_no')->default(0)->after('expiry_period_type');
        });
        Schema::table('transaction_sell_lines', function (Blueprint $table) {
            $table->text('sell_line_note', 300)->nullable()->after('tax_id');
        });
    }

    public function down()
    {
    }
}
