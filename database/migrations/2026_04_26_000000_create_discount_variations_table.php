<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDiscountVariationsTable extends Migration
{
    public function up()
    {
        Schema::create('discount_variations', function (Blueprint $table) {
            $table->integer('discount_id');
            $table->integer('variation_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('discount_variations');
    }
}
