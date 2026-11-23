<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDateFormatAndTimeFormatToBusiness extends Migration
{
    public function up()
    {
        Schema::table('business', function (Blueprint $table) {
            $table->string('date_format')->default('m/d/Y')->after('enabled_modules');
            $table->enum('time_format', [12, 24])->default(24)->after('date_format');
        });
    }

    public function down()
    {
        Schema::table('business', function (Blueprint $table) {
        });
    }
}
