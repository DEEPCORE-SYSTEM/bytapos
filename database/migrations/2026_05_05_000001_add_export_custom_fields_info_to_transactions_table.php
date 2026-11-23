<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddExportCustomFieldsInfoToTransactionsTable extends Migration
{
    public function up()
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->boolean('is_export')
                ->default(false)
                ->after('staff_note');

            $table->longText('export_custom_fields_info')
                ->nullable()
                ->after('is_export');
        });
    }

    public function down()
    {
    }
}
