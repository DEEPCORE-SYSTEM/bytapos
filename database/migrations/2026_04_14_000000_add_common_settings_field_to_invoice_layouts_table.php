<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCommonSettingsFieldToInvoiceLayoutsTable extends Migration
{
    public function up()
    {
        Schema::table('invoice_layouts', function (Blueprint $table) {
            $table->text('common_settings')->nullable()->after('module_info');
        });
    }

    public function down() {}
}
