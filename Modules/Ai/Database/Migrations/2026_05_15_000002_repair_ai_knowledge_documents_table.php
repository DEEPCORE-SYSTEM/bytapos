<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_knowledge_documents') && Schema::hasTable('ai_knowledge_tats')) {
            Schema::rename('ai_knowledge_tats', 'ai_knowledge_documents');
        }

        if (! Schema::hasTable('ai_knowledge_documents')) {
            return;
        }

        $this->ensureFileMetadataColumns();

        // A manually repaired installation can contain both names. Preserve all
        // legacy rows before removing the misspelled table.
        if (Schema::hasTable('ai_knowledge_tats')) {
            $this->copyLegacyRows();
            Schema::drop('ai_knowledge_tats');
        }
    }

    public function down(): void
    {
        // This is an irreversible data repair. Reintroducing the misspelled
        // table on rollback would make the application inconsistent again.
    }

    private function ensureFileMetadataColumns(): void
    {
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

    private function copyLegacyRows(): void
    {
        $targetColumns = Schema::getColumnListing('ai_knowledge_documents');
        $legacyColumns = Schema::getColumnListing('ai_knowledge_tats');
        $sharedColumns = array_values(array_intersect($legacyColumns, $targetColumns));

        if (! in_array('id', $sharedColumns, true)) {
            throw new RuntimeException('Cannot safely migrate ai_knowledge_tats without its id column.');
        }

        DB::table('ai_knowledge_tats')
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($sharedColumns) {
                foreach ($rows as $row) {
                    $values = array_intersect_key((array) $row, array_flip($sharedColumns));

                    if (! DB::table('ai_knowledge_documents')->where('id', $values['id'])->exists()) {
                        DB::table('ai_knowledge_documents')->insert($values);

                        continue;
                    }

                    unset($values['id']);

                    if (! $this->matchingTargetRowExists($values)) {
                        DB::table('ai_knowledge_documents')->insert($values);
                    }
                }
            }, 'id');
    }

    private function matchingTargetRowExists(array $values): bool
    {
        $query = DB::table('ai_knowledge_documents');

        foreach ($values as $column => $value) {
            $value === null
                ? $query->whereNull($column)
                : $query->where($column, $value);
        }

        return $query->exists();
    }
};
