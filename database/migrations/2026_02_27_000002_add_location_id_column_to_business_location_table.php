<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddLocationIdColumnToBusinessLocationTable extends Migration
{
    public function up()
    {
        Schema::table('business_locations', function (Blueprint $table) {
            $table->string('location_id')->nullable()->after('business_id');
        });
    }

    public function down()
    {
        Schema::table('business_locations', function (Blueprint $table) {
        });
    }
}
