<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIndexingToParentIdInTransactionPaymentsTable extends Migration
{
    public function up()
    {
        Schema::table('transaction_payments', function (Blueprint $table) {
            $table->index('parent_id');
        });
    }

    public function down()
    {
        Schema::table('transaction_payments', function (Blueprint $table) {
        });
    }
}
