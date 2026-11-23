<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMoreColumnsToCustomerGroupsTable extends Migration
{
    public function up()
    {
        Schema::table('customer_groups', function (Blueprint $table) {
            $table->string('price_calculation_type')->default('percentage')->nullable()->after('amount')->index();
            $table->integer('selling_price_group_id')->nullable()->after('price_calculation_type')->index();
        });
    }

    public function down() {}
}
