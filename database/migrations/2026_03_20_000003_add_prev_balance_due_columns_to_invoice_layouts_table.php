<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPrevBalanceDueColumnsToInvoiceLayoutsTable extends Migration
{
    public function up()
    {
        Schema::table('invoice_layouts', function (Blueprint $table) {
            $table->boolean('show_previous_bal')->default(0)->after('table_tax_headings');
            $table->string('prev_bal_label')->nullable()->after('show_previous_bal');
        });
    }

    public function down()
    {
        Schema::table('invoice_layouts', function (Blueprint $table) {
        });
    }
}
