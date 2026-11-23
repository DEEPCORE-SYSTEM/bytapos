<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddOrderAddressesColumnToTransactionsTable extends Migration
{
    public function up()
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->text('order_addresses')->nullable()->after('created_by');
        });
    }

    public function down()
    {
        Schema::table('transactions', function (Blueprint $table) {
        });
    }
}
