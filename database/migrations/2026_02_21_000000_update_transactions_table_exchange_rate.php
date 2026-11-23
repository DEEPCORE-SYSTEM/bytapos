<?php

use Illuminate\Database\Migrations\Migration;

class UpdateTransactionsTableExchangeRate extends Migration
{
    public function up()
    {
        DB::statement('ALTER TABLE transactions MODIFY COLUMN exchange_rate DECIMAL(20,3) NOT NULL DEFAULT 0');
    }

    public function down()
    {
    }
}
