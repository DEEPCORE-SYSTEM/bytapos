<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('security_alert_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id')->unique();
            $table->boolean('enabled')->default(false);
            $table->json('events')->nullable();
            $table->boolean('whatsapp_enabled')->default(false);
            $table->boolean('email_enabled')->default(false);
            $table->string('whatsapp_recipient', 20)->nullable();
            $table->string('email_recipient')->nullable();
            $table->string('phone_number_id', 64)->nullable();
            $table->text('access_token')->nullable();
            $table->string('template_name', 128)->nullable();
            $table->string('template_language', 20)->default('es');
            $table->string('api_version', 10)->default('v24.0');
            $table->timestamps();
        });

        Schema::create('security_alert_deliveries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('event_id')->index();
            $table->unsignedBigInteger('business_id')->index();
            $table->string('channel', 20);
            $table->string('recipient');
            $table->string('status', 20)->default('pending');
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('available_at')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->string('provider_id')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
            $table->unique(['event_id', 'channel', 'recipient']);
            $table->index(['status', 'available_at']);
        });

        Schema::create('security_alert_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('event_key')->unique();
            $table->unsignedBigInteger('business_id')->index();
            $table->unsignedBigInteger('location_id')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('type', 80);
            $table->json('details');
            $table->timestamp('occurred_at');
            $table->timestamps();
            $table->index(['business_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('security_alert_deliveries');
        Schema::dropIfExists('security_alert_events');
        Schema::dropIfExists('security_alert_settings');
    }
};
