<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMfgDateAndExpDatePurchaseLinesTable extends Migration
{
    public function up()
    {
        Schema::table('purchase_lines', function (Blueprint $table) {
            $table->date('mfg_date')->after('tax_id')->nullable();
            $table->date('exp_date')->after('mfg_date')->nullable();
        });
    }

    public function down()
    {
        Schema::table('purchase_lines', function (Blueprint $table) {
        });
    }
}
