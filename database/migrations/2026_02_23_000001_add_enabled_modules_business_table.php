<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddEnabledModulesBusinessTable extends Migration
{
    public function up()
    {
        Schema::table('business', function (Blueprint $table) {
            $table->text('enabled_modules')
                ->after('currency_symbol_placement')
                ->nullable();
        });
    }

    public function down()
    {
        Schema::table('business', function (Blueprint $table) {
        });
    }
}
