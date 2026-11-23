<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class ModifyCashRegisterTransactionsTable extends Migration
{
    public function up()
    {
        DB::statement('ALTER TABLE cash_register_transactions MODIFY COLUMN transaction_type VARCHAR(191);');
    }

    public function down()
    {
    }
}
