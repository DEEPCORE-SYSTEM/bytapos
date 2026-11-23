<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddRowsPositionsForProducts extends Migration
{
    public function up()
    {
        Schema::table('business', function (Blueprint $table) {
            $table->boolean('enable_row')->after('enable_racks')->default(false);
            $table->boolean('enable_position')->after('enable_row')->default(false);
        });

        Schema::table('product_racks', function (Blueprint $table) {
            $table->string('row')->after('rack')->nullable();
            $table->string('position')->after('row')->nullable();
        });
    }

    public function down()
    {
        Schema::table('business', function (Blueprint $table) {
            $table->dropColumn('enable_row');
            $table->dropColumn('enable_position');
        });

        Schema::table('product_racks', function (Blueprint $table) {
            $table->dropColumn('row');
            $table->dropColumn('position');
        });
    }
}
