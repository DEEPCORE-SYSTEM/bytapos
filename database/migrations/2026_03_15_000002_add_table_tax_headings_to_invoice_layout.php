<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTableTaxHeadingsToInvoiceLayout extends Migration
{
    public function up()
    {
        Schema::table('invoice_layouts', function (Blueprint $table) {
            $table->text('table_tax_headings')->nullable()->after('cn_amount_label');
        });
    }

    public function down()
    {
        Schema::table('invoice_layouts', function (Blueprint $table) {
        });
    }
}
