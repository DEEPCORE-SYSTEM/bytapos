<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddItemAdditionMethodToBusinessTable extends Migration
{
    public function up()
    {
        Schema::table('business', function (Blueprint $table) {
            $table->boolean('item_addition_method')->default(1)->after('sales_cmsn_agnt');
        });
    }

    public function down()
    {
        Schema::table('business', function (Blueprint $table) {
        });
    }
}
