<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('media')
            ->where('model_type', 'Modules\\Essentials\\Entities\\ToDo')
            ->where(function ($query) {
                $query->whereNull('model_media_type')
                    ->orWhere('model_media_type', '!=', 'private_todo_document');
            })
            ->orderBy('id')
            ->chunkById(100, function ($mediaItems) {
                foreach ($mediaItems as $media) {
                    $legacyPath = 'media/'.basename((string) $media->file_name);
                    if (! Storage::disk('local')->exists($legacyPath)) {
                        continue;
                    }

                    $privatePath = 'essentials/todo/'.(int) $media->business_id.'/'.(int) $media->model_id.'/'.basename((string) $media->file_name);
                    $stream = Storage::disk('local')->readStream($legacyPath);
                    if ($stream === false) {
                        continue;
                    }

                    try {
                        if (Storage::disk('private')->writeStream($privatePath, $stream)) {
                            DB::table('media')->where('id', $media->id)->update([
                                'file_name' => $privatePath,
                                'model_media_type' => 'private_todo_document',
                                'updated_at' => now(),
                            ]);
                            Storage::disk('local')->delete($legacyPath);
                        }
                    } finally {
                        if (is_resource($stream)) {
                            fclose($stream);
                        }
                    }
                }
            });
    }

    public function down(): void
    {
        DB::table('media')
            ->where('model_type', 'Modules\\Essentials\\Entities\\ToDo')
            ->where('model_media_type', 'private_todo_document')
            ->orderBy('id')
            ->chunkById(100, function ($mediaItems) {
                foreach ($mediaItems as $media) {
                    $privatePath = (string) $media->file_name;
                    if (! Storage::disk('private')->exists($privatePath)) {
                        continue;
                    }

                    $legacyPath = 'media/'.basename($privatePath);
                    $stream = Storage::disk('private')->readStream($privatePath);
                    if ($stream === false) {
                        continue;
                    }

                    try {
                        if (Storage::disk('local')->writeStream($legacyPath, $stream)) {
                            DB::table('media')->where('id', $media->id)->update([
                                'file_name' => basename($privatePath),
                                'model_media_type' => null,
                                'updated_at' => now(),
                            ]);
                            Storage::disk('private')->delete($privatePath);
                        }
                    } finally {
                        if (is_resource($stream)) {
                            fclose($stream);
                        }
                    }
                }
            });
    }
};
