<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class ChangeDesignColumnTypeInInvoiceLayoutsTable extends Migration
{
    public function up()
    {
        DB::statement("ALTER TABLE invoice_layouts MODIFY COLUMN design VARCHAR(190) DEFAULT 'classic'");
    }

    public function down()
    {
    }
}
