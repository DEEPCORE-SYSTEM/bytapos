<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIsSuspendColumnToTransactionsTable extends Migration
{
    public function up()
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->boolean('is_suspend')->default(0)->after('is_direct_sale');
        });
    }

    public function down()
    {
        Schema::table('transactions', function (Blueprint $table) {
        });
    }
}
