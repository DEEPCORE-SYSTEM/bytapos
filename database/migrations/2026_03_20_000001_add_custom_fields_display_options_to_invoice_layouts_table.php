<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCustomFieldsDisplayOptionsToInvoiceLayoutsTable extends Migration
{
    public function up()
    {
        Schema::table('invoice_layouts', function (Blueprint $table) {
            $table->text('product_custom_fields')->nullable()->after('table_tax_headings');
            $table->text('contact_custom_fields')->nullable()->after('product_custom_fields');
            $table->text('location_custom_fields')->nullable()->after('contact_custom_fields');
        });
    }

    public function down()
    {
        Schema::table('invoice_layouts', function (Blueprint $table) {
        });
    }
}
