<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_settings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('business_id')->unique();
            $table->boolean('support_enabled')->default(false);
            $table->string('support_provider', 40)->default('openai');
            $table->string('support_model', 120)->nullable();
            $table->text('support_prompt')->nullable();
            $table->text('support_scope')->nullable();
            $table->string('support_handoff_channel')->nullable();
            $table->boolean('vision_enabled')->default(false);
            $table->string('vision_provider', 40)->default('openai');
            $table->string('vision_model', 120)->nullable();
            $table->string('vision_endpoint')->nullable();
            $table->text('vision_use_cases')->nullable();
            $table->string('runtime_base_url')->nullable();
            $table->string('training_device', 50)->nullable();
            $table->string('training_stack', 80)->default('python_fastapi_openai');
            $table->text('dataset_notes')->nullable();
            $table->timestamps();

            $table->index('business_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_settings');
    }
};
