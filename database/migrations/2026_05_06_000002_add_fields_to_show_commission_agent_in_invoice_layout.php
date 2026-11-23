<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFieldsToShowCommissionAgentInInvoiceLayout extends Migration
{
    public function up()
    {
        Schema::table('invoice_layouts', function (Blueprint $table) {
            $table->string('commission_agent_label')->nullable()->after('customer_label');
            $table->boolean('show_commission_agent')->default(0)->after('commission_agent_label');
        });
    }

    public function down() {}
}
