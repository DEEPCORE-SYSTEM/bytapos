<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Piloto: una conexión (número) y una sucursal por negocio.
        Schema::create('whatsapp_connections', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('business_id')->unique();
            $table->unsignedInteger('location_id')->nullable()->index();
            $table->boolean('is_active')->default(false);
            $table->string('mode', 16)->default('manual'); // automatic | manual
            $table->string('display_phone', 32)->nullable();
            $table->string('phone_number_id', 64)->nullable()->unique();
            $table->string('waba_id', 64)->nullable();
            $table->string('api_version', 16)->default('v24.0');
            // Secretos: cifrados con APP_KEY (cast "encrypted") o referenciados
            // por configuración segura del servidor (credentials_ref).
            $table->string('credentials_ref', 40)->nullable();
            $table->text('access_token')->nullable();
            $table->text('app_secret')->nullable();
            $table->text('verify_token')->nullable();
            $table->string('webhook_key', 64)->unique();
            // Listas de precios públicas autorizadas: ["default", <id grupo>...]
            $table->json('price_lists')->nullable();
            $table->boolean('ai_interpretation')->default(false);
            $table->timestamp('last_webhook_at')->nullable();
            $table->timestamps();
        });

        Schema::create('whatsapp_conversations', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('business_id')->index();
            $table->unsignedInteger('connection_id');
            $table->unsignedInteger('location_id')->nullable();
            $table->string('wa_id', 32); // número del cliente según Meta
            $table->string('contact_name', 191)->nullable();
            $table->string('mode', 16)->default('bot'); // bot | manual
            $table->unsignedInteger('assigned_user_id')->nullable()->index();
            $table->timestamp('taken_at')->nullable();
            $table->boolean('needs_attention')->default(false);
            $table->unsignedInteger('unread_count')->default(0);
            $table->json('bot_context')->nullable();
            $table->timestamp('last_inbound_at')->nullable();
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['connection_id', 'wa_id']);
            $table->foreign('connection_id')->references('id')->on('whatsapp_connections')->onDelete('cascade');
        });

        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('business_id')->index();
            $table->unsignedInteger('connection_id');
            $table->unsignedInteger('conversation_id');
            $table->string('direction', 8);  // in | out
            $table->string('sender', 16);    // customer | bot | agent
            $table->unsignedInteger('user_id')->nullable();
            $table->string('provider_message_id', 191)->nullable();
            $table->string('reply_to_provider_id', 191)->nullable();
            $table->string('type', 32)->default('text');
            $table->text('body')->nullable();
            // Entrante: queued | processing | processed | skipped_manual | ignored | failed
            // Saliente: pending | sent | delivered | read | failed
            $table->string('status', 24)->index();
            $table->string('error_code', 64)->nullable();
            $table->string('error_message', 255)->nullable();
            $table->unsignedBigInteger('provider_timestamp')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamps();

            // Deduplicación de reintentos de Meta.
            $table->unique(['connection_id', 'provider_message_id']);
            $table->index(['conversation_id', 'id']);
            $table->foreign('conversation_id')->references('id')->on('whatsapp_conversations')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_messages');
        Schema::dropIfExists('whatsapp_conversations');
        Schema::dropIfExists('whatsapp_connections');
    }
};
