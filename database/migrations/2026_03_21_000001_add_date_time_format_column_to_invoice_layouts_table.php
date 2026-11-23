<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDateTimeFormatColumnToInvoiceLayoutsTable extends Migration
{
    public function up()
    {
        Schema::table('invoice_layouts', function (Blueprint $table) {
            $table->string('date_time_format')->nullable()->after('date_label');
        });
    }

    public function down()
    {
        Schema::table('invoice_layouts', function (Blueprint $table) {
        });
    }
}
