<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Some installations may already have the table created with the
        // historical typo. Reuse it instead of creating a second, empty table.
        if (! Schema::hasTable('ai_knowledge_documents') && Schema::hasTable('ai_knowledge_tats')) {
            Schema::rename('ai_knowledge_tats', 'ai_knowledge_documents');

            return;
        }

        if (Schema::hasTable('ai_knowledge_documents')) {
            return;
        }

        Schema::create('ai_knowledge_documents', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('business_id');
            $table->string('title');
            $table->string('scope', 30)->default('support');
            $table->string('source_type', 30)->default('manual');
            $table->string('source_reference')->nullable();
            $table->longText('content')->nullable();
            $table->text('tags')->nullable();
            $table->string('status', 30)->default('draft');
            $table->timestamps();

            $table->index(['business_id', 'scope']);
            $table->index(['business_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_knowledge_documents');
    }
};
