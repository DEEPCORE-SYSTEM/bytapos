<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddWeighingScaleSettingsInBusinessSettingsTable extends Migration
{
    public function up()
    {
        Schema::table('business', function (Blueprint $table) {
            $table->text('weighing_scale_setting')->after('pos_settings')->comment('used to store the configuration of weighing scale');
        });
    }

    public function down()
    {
        Schema::table('business', function (Blueprint $table) {
        });
    }
}
