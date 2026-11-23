<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddServiceStaffColumnsToTransactionSellLinesTable extends Migration
{
    public function up()
    {
        Schema::table('transaction_sell_lines', function (Blueprint $table) {
            $table->integer('res_service_staff_id')->nullable()->after('sell_line_note');
            $table->string('res_line_order_status')->nullable()->after('res_service_staff_id');
        });
    }

    public function down() {}
}
