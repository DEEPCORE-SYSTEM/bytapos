<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddModulesFieldsInInvoiceLayoutTable extends Migration
{
    public function up()
    {
        Schema::table('invoice_layouts', function (Blueprint $table) {
            $table->text('module_info')
                ->after('footer_text')
                ->nullable();
        });
    }

    public function down()
    {
    }
}
