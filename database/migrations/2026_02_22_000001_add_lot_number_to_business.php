<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddLotNumberToBusiness extends Migration
{
    public function up()
    {
        Schema::table('business', function (Blueprint $table) {
            $table->boolean('enable_lot_number')->after('enable_purchase_status')->default(false);
        });

        Schema::table('purchase_lines', function (Blueprint $table) {
            $table->string('lot_number')->after('exp_date')->nullable();
        });
    }

    public function down()
    {
        Schema::table('business', function (Blueprint $table) {
            $table->dropColumn('enable_lot_number');
        });

        Schema::table('purchase_lines', function (Blueprint $table) {
            $table->dropColumn('lot_number');
        });
    }
}
