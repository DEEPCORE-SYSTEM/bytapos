<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class ChangeCardTypeColumnToVarcharInTransactionPaymentsTable extends Migration
{
    public function up()
    {
        DB::statement('ALTER TABLE transaction_payments MODIFY card_type VARCHAR(191) DEFAULT NULL');
    }

    public function down()
    {
    }
}
