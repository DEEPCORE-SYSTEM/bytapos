<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddColumnsForVariableProductModifications extends Migration
{
    public function up()
    {
        Schema::table('product_variations', function (Blueprint $table) {
            $table->integer('variation_template_id')->nullable()->after('id');
        });

        Schema::table('variations', function (Blueprint $table) {
            $table->integer('variation_value_id')->nullable()->after('product_variation_id');
        });
    }

    public function down()
    {
    }
}
