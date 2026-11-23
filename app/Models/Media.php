<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Media extends Model
{
    protected $guarded = ['id'];

    protected $appends = ['display_name', 'display_url'];

    public function mediable()
    {
        return $this->morphTo();
    }

    public function getDisplayNameAttribute()
    {
        $array = explode('_', $this->file_name, 3);

        return ! empty($array[2]) ? $array[2] : $array[1];
    }

    public function getDisplayUrlAttribute()
    {
        $path = asset('/uploads/media/'.rawurlencode($this->file_name));

        return $path;
    }

    public function getDisplayPathAttribute()
    {
        $path = public_path('uploads/media').'/'.rawurlencode($this->file_name);

        return $path;
    }

    public function thumbnail($size = [60, 60], $class = null)
    {
        $html = '<img';
        $html .= ' src="'.$this->display_url.'"';
        $html .= ' width="'.$size[0].'"';
        $html .= ' height="'.$size[1].'"';

        if (! empty($class)) {
            $html .= ' class="'.$class.'"';
        }

        $html .= '>';

        return $html;
    }

    public static function uploadMedia($business_id, $model, $request, $file_name, $is_single = false, $model_media_type = null)
    {
        if (config('app.env') == 'demo') {
            return null;
        }

        if ($request->hasFile($file_name)) {
            $files = $request->file($file_name);
            $uploaded_files = [];

            if (is_array($files)) {
                foreach ($files as $file) {
                    $uploaded_file = Media::uploadFile($file);

                    if (! empty($uploaded_file)) {
                        $uploaded_files[] = $uploaded_file;
                    }
                }
            } else {
                $uploaded_file = Media::uploadFile($files);
                if (! empty($uploaded_file)) {
                    $uploaded_files[] = $uploaded_file;
                }
            }

            if ($is_single) {
                $uploaded_files = $uploaded_files[0] ?? null;
            }
            Media::attachMediaToModel($model, $business_id, $uploaded_files, $request, $model_media_type);
        }
    }

    public static function uploadFile($file)
    {
        $file_name = null;
        $allowedExtensions = collect(config('security.input_validation.allowed_file_types', []))
            ->flatten()
            ->map(fn ($extension) => strtolower((string) $extension))
            ->merge(['csv', 'txt'])
            ->unique()
            ->all();
        $blockedExtensions = array_map('strtolower', config('security.input_validation.blocked_extensions', []));
        $extension = strtolower((string) $file->getClientOriginalExtension());

        if ($file->isValid()
            && $file->getSize() <= config('constants.document_size_limit')
            && in_array($extension, $allowedExtensions, true)
            && ! in_array($extension, $blockedExtensions, true)) {
            $originalBaseName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $safeBaseName = Str::slug(mb_substr($originalBaseName, 0, 80)) ?: 'archivo';
            $new_file_name = Str::random(40).'_'.$safeBaseName.'.'.$extension;
            if ($file->storeAs('/media', $new_file_name)) {
                $file_name = $new_file_name;
            }
        }

        return $file_name;
    }

    public static function uploadPrivateFile($file, string $directory): ?string
    {
        $allowedExtensions = collect(config('security.input_validation.allowed_file_types', []))
            ->flatten()
            ->map(fn ($extension) => strtolower((string) $extension))
            ->merge(['csv', 'txt'])
            ->unique()
            ->all();
        $blockedExtensions = array_map('strtolower', config('security.input_validation.blocked_extensions', []));
        $extension = strtolower((string) $file->getClientOriginalExtension());

        if (! $file->isValid()
            || $file->getSize() > config('constants.document_size_limit')
            || ! in_array($extension, $allowedExtensions, true)
            || in_array($extension, $blockedExtensions, true)) {
            return null;
        }

        $safeBaseName = Str::slug(mb_substr(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 0, 80)) ?: 'archivo';
        $fileName = Str::random(40).'_'.$safeBaseName.'.'.$extension;
        $directory = trim($directory, '/');

        return $file->storeAs($directory, $fileName, 'private') ?: null;
    }

    public static function deleteMedia($business_id, $media_id)
    {
        $media = Media::where('business_id', $business_id)
            ->findOrFail($media_id);

        $media_path = public_path('uploads/media/'.$media->file_name);

        if (file_exists($media_path)) {
            unlink($media_path);
        }
        $media->delete();
    }

    public function uploaded_by_user()
    {
        return $this->belongsTo(\App\Models\User::class, 'uploaded_by');
    }

    public static function attachMediaToModel($model, $business_id, $uploaded_files, $request = null, $model_media_type = null)
    {
        if (! empty($uploaded_files)) {
            if (is_array($uploaded_files)) {
                $media_obj = [];
                foreach ($uploaded_files as $value) {
                    $media_obj[] = new \App\Models\Media([
                        'file_name' => $value,
                        'business_id' => $business_id,
                        'description' => ! empty($request->description) ? $request->description : null,
                        'uploaded_by' => auth()->id(),
                        'model_media_type' => $model_media_type,
                    ]);
                }

                $model->media()->saveMany($media_obj);
            } else {
                $model->media()->delete();

                $media_obj = new \App\Models\Media([
                    'file_name' => $uploaded_files,
                    'business_id' => $business_id,
                    'description' => ! empty($request->description) ? $request->description : null,
                    'uploaded_by' => auth()->id(),
                    'model_media_type' => $model_media_type,
                ]);
                $model->media()->save($media_obj);
            }
        }
    }
}
