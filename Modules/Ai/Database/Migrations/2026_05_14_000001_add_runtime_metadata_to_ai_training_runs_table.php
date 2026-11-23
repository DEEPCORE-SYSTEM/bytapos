<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_training_runs', function (Blueprint $table) {
            $table->json('training_params')->nullable()->after('model');
            $table->string('runtime_run_id', 120)->nullable()->after('status');
            $table->string('runtime_status_url')->nullable()->after('runtime_run_id');
            $table->string('runtime_last_status', 40)->nullable()->after('runtime_status_url');
            $table->json('runtime_meta')->nullable()->after('runtime_last_status');
            $table->dateTime('runtime_synced_at')->nullable()->after('runtime_meta');

            $table->index(['business_id', 'runtime_run_id']);
        });
    }

    public function down(): void
    {
        Schema::table('ai_training_runs', function (Blueprint $table) {
            $table->dropIndex(['business_id', 'runtime_run_id']);
            $table->dropColumn([
                'training_params',
                'runtime_run_id',
                'runtime_status_url',
                'runtime_last_status',
                'runtime_meta',
                'runtime_synced_at',
            ]);
        });
    }
};
