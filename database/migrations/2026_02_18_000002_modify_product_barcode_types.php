<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ModifyProductBarcodeTypes extends Migration
{
    public function up()
    {
        Schema::table('products', function (Blueprint $table) {

            if (DB::getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE `products` CHANGE `barcode_type` `barcode_type` ENUM('C39','C128','EAN13','EAN8','UPCA','UPCE') DEFAULT 'C128'");
            }
        });
    }

    public function down()
    {
        Schema::table('products', function (Blueprint $table) {
        });
    }
}
