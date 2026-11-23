<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddRefNoColumnToTransactionPaymentsTable extends Migration
{
    public function up()
    {
        Schema::table('transaction_payments', function (Blueprint $table) {
            $table->string('payment_ref_no')->nullable()->after('note');
        });
    }

    public function down()
    {
        Schema::table('transaction_payments', function (Blueprint $table) {
        });
    }
}
