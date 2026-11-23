<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AddPrimaryKeyInSystemTable extends Migration
{
    public function up()
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('system', function (Blueprint $table) {

            $table->increments('id')->first();
        });
    }

    public function down()
    {
        if (Schema::hasColumn('system', 'id')) {
            Schema::table('system', function (Blueprint $table) {
                $table->dropColumn('id');
            });
        }
    }
}
