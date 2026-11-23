<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('security_alert_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('provider_id')->index();
            $table->string('status', 20);
            $table->unsignedBigInteger('provider_timestamp');
            $table->timestamps();
            $table->unique(['provider_id', 'status', 'provider_timestamp'], 'security_receipt_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('security_alert_receipts');
    }
};
