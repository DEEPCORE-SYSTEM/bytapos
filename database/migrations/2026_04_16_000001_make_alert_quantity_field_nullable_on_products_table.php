<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class MakeAlertQuantityFieldNullableOnProductsTable extends Migration
{
    public function up()
    {
        DB::statement('ALTER TABLE products MODIFY COLUMN alert_quantity DECIMAL(22, 4) DEFAULT NULL');
    }

    public function down()
    {
    }
}
