<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ChangeTaxFieldToNullableInBusinessTable extends Migration
{
    public function up()
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE business MODIFY COLUMN tax_number_1 VARCHAR(100)');
            DB::statement('ALTER TABLE business MODIFY COLUMN tax_label_1 VARCHAR(10)');
        }
    }

    public function down()
    {
        Schema::table('business', function (Blueprint $table) {
        });
    }
}
