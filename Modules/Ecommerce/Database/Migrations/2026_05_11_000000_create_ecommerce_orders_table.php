<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ecommerce_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('location_id');
            $table->string('order_number')->unique();
            $table->string('status')->default('pending');
            $table->string('customer_name');
            $table->string('customer_email')->nullable();
            $table->string('customer_phone', 50);
            $table->text('customer_address');
            $table->text('notes')->nullable();
            $table->string('currency_code', 12)->nullable();
            $table->decimal('subtotal', 22, 4)->default(0);
            $table->decimal('total', 22, 4)->default(0);
            $table->json('items');
            $table->timestamp('placed_at')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'location_id']);
            $table->index(['business_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecommerce_orders');
    }
};
