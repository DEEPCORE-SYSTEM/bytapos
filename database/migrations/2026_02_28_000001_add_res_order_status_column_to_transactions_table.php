<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddResOrderStatusColumnToTransactionsTable extends Migration
{
    public function up()
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->enum('res_order_status', ['received', 'cooked', 'served'])->nullable()->after('res_waiter_id');
        });
    }

    public function down()
    {
        Schema::table('transactions', function (Blueprint $table) {});
    }
}
