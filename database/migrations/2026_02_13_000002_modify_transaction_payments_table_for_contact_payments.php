<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ModifyTransactionPaymentsTableForContactPayments extends Migration
{
    public function up()
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE transaction_payments MODIFY COLUMN transaction_id INT UNSIGNED DEFAULT NULL');
        }

        Schema::table('transaction_payments', function (Blueprint $table) {
            $table->integer('payment_for')->after('created_by')->nullable();
            $table->integer('parent_id')->after('payment_for')->nullable();
        });
    }

    public function down()
    {
        Schema::table('transaction_payments', function (Blueprint $table) {
            $table->dropColumn(['payment_for', 'parent_id']);
        });
    }
}
