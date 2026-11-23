<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ecommerce_ai_conversations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('business_id');
            $table->unsignedInteger('contact_id');
            $table->unsignedInteger('location_id')->nullable();
            $table->string('title')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'contact_id', 'last_message_at'], 'ecom_ai_conversation_customer_idx');
        });

        Schema::create('ecommerce_ai_messages', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('conversation_id');
            $table->enum('role', ['user', 'assistant']);
            $table->text('content');
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->foreign('conversation_id')->references('id')->on('ecommerce_ai_conversations')->cascadeOnDelete();
            $table->index(['conversation_id', 'created_at']);
        });

        Schema::create('ecommerce_customer_activities', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('business_id');
            $table->unsignedInteger('contact_id');
            $table->unsignedInteger('location_id')->nullable();
            $table->unsignedInteger('product_id')->nullable();
            $table->unsignedInteger('variation_id')->nullable();
            $table->string('type', 50);
            $table->json('metadata')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['business_id', 'contact_id', 'occurred_at'], 'ecom_activity_customer_idx');
            $table->index(['contact_id', 'type']);
        });

        Schema::create('ecommerce_customer_preferences', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('business_id');
            $table->unsignedInteger('contact_id');
            $table->boolean('personalized_recommendations')->default(true);
            $table->boolean('operational_emails')->default(true);
            $table->boolean('marketing_emails')->default(false);
            $table->timestamps();

            $table->unique(['business_id', 'contact_id'], 'ecom_customer_preferences_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecommerce_customer_preferences');
        Schema::dropIfExists('ecommerce_customer_activities');
        Schema::dropIfExists('ecommerce_ai_messages');
        Schema::dropIfExists('ecommerce_ai_conversations');
    }
};
