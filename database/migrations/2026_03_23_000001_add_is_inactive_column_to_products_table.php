<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIsInactiveColumnToProductsTable extends Migration
{
    public function up()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_inactive')->default(0)->after('created_by');
        });
    }

    public function down()
    {
        Schema::table('products', function (Blueprint $table) {
        });
    }
}
