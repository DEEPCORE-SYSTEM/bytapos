<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTaxFieldsInvoiceLayout extends Migration
{
    public function up()
    {
        Schema::table('invoice_layouts', function (Blueprint $table) {
            $table->string('client_tax_label')->after('client_id_label')->nullable();
            $table->string('cat_code_label')->after('table_subtotal_label')->nullable();
        });
    }

    public function down()
    {
        Schema::table('invoice_layouts', function (Blueprint $table) {
        });
    }
}
