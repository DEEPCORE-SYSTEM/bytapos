<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;


return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ecommerce_order_sales')) {
            return;
        }

        Schema::create('ecommerce_order_sales', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ecommerce_order_id');
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('location_id');
            $table->unsignedBigInteger('transaction_id');
            $table->decimal('total', 22, 4)->default(0);
            $table->timestamps();

            $table->foreign('ecommerce_order_id')->references('id')->on('ecommerce_orders')->cascadeOnDelete();
            $table->unique(['ecommerce_order_id', 'location_id'], 'ecom_order_sales_order_location_unique');
            $table->index(['business_id', 'location_id']);
            $table->index('transaction_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecommerce_order_sales');
    }
};
