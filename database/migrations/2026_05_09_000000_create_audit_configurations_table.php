<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_configurations', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('business_id');
            $table->boolean('enabled')->default(true);
            $table->integer('retention_days')->default(365);
            $table->enum('log_level', ['all', 'important', 'critical'])->default('all');
            $table->json('sensitive_fields')->nullable();
            $table->json('excluded_actions')->nullable();
            $table->boolean('real_time_alerts')->default(true);
            $table->boolean('email_alerts')->default(false);
            $table->timestamps();
            
            $table->unique('business_id');
            
            $table->foreign('business_id')->references('id')->on('business')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_configurations');
    }
};