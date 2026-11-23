<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIndexingToAccountTransactionsTable extends Migration
{
    public function up()
    {
        Schema::table('account_transactions', function (Blueprint $table) {
            $table->index('operation_date');
        });
    }

    public function down()
    {
        Schema::table('account_transactions', function (Blueprint $table) {
        });
    }
}
