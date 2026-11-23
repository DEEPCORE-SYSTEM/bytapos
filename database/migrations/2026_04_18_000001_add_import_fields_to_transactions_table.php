<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddImportFieldsToTransactionsTable extends Migration
{
    public function up()
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->integer('import_batch')->nullable()->after('created_by');
            $table->datetime('import_time')->nullable()->after('import_batch');
        });
    }

    public function down() {}
}
