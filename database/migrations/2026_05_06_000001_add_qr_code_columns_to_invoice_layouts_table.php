<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddQrCodeColumnsToInvoiceLayoutsTable extends Migration
{
    public function up()
    {
        Schema::table('invoice_layouts', function (Blueprint $table) {
            $table->boolean('show_qr_code')->default(0)->after('business_id');
            $table->text('qr_code_fields')->nullable()->after('show_qr_code');
        });
    }

    public function down() {}
}
