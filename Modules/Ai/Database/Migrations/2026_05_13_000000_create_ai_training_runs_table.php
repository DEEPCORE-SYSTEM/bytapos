<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_training_runs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('business_id');
            $table->unsignedBigInteger('dataset_id')->nullable();
            $table->string('run_name');
            $table->string('stack', 80);
            $table->string('provider', 40);
            $table->string('model', 120)->nullable();
            $table->string('status', 30)->default('planned');
            $table->text('metrics_summary')->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'status']);
            $table->index('dataset_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_training_runs');
    }
};
