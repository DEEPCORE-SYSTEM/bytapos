<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProductLocationsTable extends Migration
{
    public function up()
    {
        Schema::create('product_locations', function (Blueprint $table) {
            $table->integer('product_id')->index();
            $table->integer('location_id')->index();
        });
    }

    public function down()
    {
        Schema::dropIfExists('product_locations');
    }
}
