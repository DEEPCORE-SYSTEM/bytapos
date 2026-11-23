<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The original create migration used the misspelled table name. This
        // migration is the first one that consumes the table, so it is also the
        // recovery point for installations that stopped during module install.
        if (! Schema::hasTable('ai_knowledge_documents') && Schema::hasTable('ai_knowledge_tats')) {
            Schema::rename('ai_knowledge_tats', 'ai_knowledge_documents');
        }

        if (! Schema::hasTable('ai_knowledge_documents')) {
            return;
        }

        Schema::table('ai_knowledge_documents', function (Blueprint $table) {
            if (! Schema::hasColumn('ai_knowledge_documents', 'storage_disk')) {
                $table->string('storage_disk', 50)->nullable()->after('source_reference');
            }
            if (! Schema::hasColumn('ai_knowledge_documents', 'file_path')) {
                $table->string('file_path')->nullable()->after('storage_disk');
            }
            if (! Schema::hasColumn('ai_knowledge_documents', 'mime_type')) {
                $table->string('mime_type', 120)->nullable()->after('file_path');
            }
            if (! Schema::hasColumn('ai_knowledge_documents', 'file_size')) {
                $table->unsignedBigInteger('file_size')->nullable()->after('mime_type');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('ai_knowledge_documents')) {
            return;
        }

        $columns = array_values(array_filter(
            ['storage_disk', 'file_path', 'mime_type', 'file_size'],
            fn (string $column) => Schema::hasColumn('ai_knowledge_documents', $column)
        ));

        if (empty($columns)) {
            return;
        }

        Schema::table('ai_knowledge_documents', function (Blueprint $table) use ($columns) {
            $table->dropColumn($columns);
        });
    }
};
