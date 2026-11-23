<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPreferPaymentAccountColumnsToTransactionsTable extends Migration
{
    public function up()
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('prefer_payment_method')
                ->nullable()
                ->after('created_by');

            $table->integer('prefer_payment_account')
                ->nullable()
                ->after('prefer_payment_method');
        });
    }

    public function down()
    {
    }
}
