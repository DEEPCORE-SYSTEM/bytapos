<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateSystemTable extends Migration
{
    public function up()
    {
        Schema::create('system', function (Blueprint $table) {
            $table->string('key');
            $table->text('value')->nullable();
        });

        $version = config('author.app_version');

        DB::table('system')->insert(
            ['key' => 'db_version', 'value' => $version]
        );
    }

    public function down()
    {
        Schema::dropIfExists('system');
    }
}
