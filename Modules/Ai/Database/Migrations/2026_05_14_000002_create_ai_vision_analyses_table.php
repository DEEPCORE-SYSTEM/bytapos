<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_vision_analyses', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('business_id');
            $table->string('notable_type', 190);
            $table->unsignedBigInteger('notable_id');
            $table->string('source_context', 80)->default('repair_job_sheet');
            $table->string('provider', 40)->nullable();
            $table->string('model', 120)->nullable();
            $table->string('status', 40)->default('requested');
            $table->text('prompt')->nullable();
            $table->json('image_paths')->nullable();
            $table->longText('analysis')->nullable();
            $table->json('runtime_meta')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'source_context']);
            $table->index(['notable_type', 'notable_id']);
            $table->index(['business_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_vision_analyses');
    }
};
