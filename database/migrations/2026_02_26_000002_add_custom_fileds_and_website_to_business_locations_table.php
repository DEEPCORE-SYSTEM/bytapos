<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCustomFiledsAndWebsiteToBusinessLocationsTable extends Migration
{
    public function up()
    {
        Schema::table('business_locations', function (Blueprint $table) {
            $table->string('website')->nullable()->after('email');
            $table->string('custom_field1')->nullable()->after('website');
            $table->string('custom_field2')->nullable()->after('custom_field1');
            $table->string('custom_field3')->nullable()->after('custom_field2');
            $table->string('custom_field4')->nullable()->after('custom_field3');
        });
    }

    public function down()
    {
        Schema::table('business_locations', function (Blueprint $table) {
        });
    }
}
