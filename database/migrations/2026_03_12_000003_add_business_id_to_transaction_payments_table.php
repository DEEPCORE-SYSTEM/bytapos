<?php

use App\Models\TransactionPayment;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBusinessIdToTransactionPaymentsTable extends Migration
{
    public function up()
    {
        Schema::table('transaction_payments', function (Blueprint $table) {
            $table->integer('business_id')->after('transaction_id')->nullable();
        });

        $transaction_payments = TransactionPayment::with(['created_user'])->get();
        foreach ($transaction_payments as $transaction_payment) {
            $transaction_payment->business_id = optional($transaction_payment->created_user)->business_id;
            $transaction_payment->save();
        }
    }

    public function down()
    {
        Schema::table('transaction_payments', function (Blueprint $table) {
        });
    }
}
