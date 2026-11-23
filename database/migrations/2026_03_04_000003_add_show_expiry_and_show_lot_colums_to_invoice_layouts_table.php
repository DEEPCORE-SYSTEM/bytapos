<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddShowExpiryAndShowLotColumsToInvoiceLayoutsTable extends Migration
{
    public function up()
    {
        Schema::table('invoice_layouts', function (Blueprint $table) {
            $table->boolean('show_expiry')->default(0)->after('show_cat_code');
            $table->boolean('show_lot')->default(0)->after('show_expiry');
        });
    }

    public function down()
    {
        Schema::table('invoice_layouts', function (Blueprint $table) {
        });
    }
}
