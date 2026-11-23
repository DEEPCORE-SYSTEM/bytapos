<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddShippingCustomFieldsToTransactionsTable extends Migration
{
    public function up()
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('shipping_custom_field_1')->nullable()->after('shipping_charges');
            $table->string('shipping_custom_field_2')->nullable()->after('shipping_custom_field_1');
            $table->string('shipping_custom_field_3')->nullable()->after('shipping_custom_field_2');
            $table->string('shipping_custom_field_4')->nullable()->after('shipping_custom_field_3');
            $table->string('shipping_custom_field_5')->nullable()->after('shipping_custom_field_4');
        });
    }

    public function down() {}
}
