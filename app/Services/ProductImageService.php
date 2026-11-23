<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ProductImageService
{
    public function store(UploadedFile $file): ?string
    {
        if (config('app.env') === 'demo') {
            return null;
        }

        $source = $this->decode($file);

        try {
            $source = $this->applyExifOrientation($source, $file);
            $image = $this->resize($source);

            try {
                ob_start();
                $encoded = imagewebp($image, null, (int) config('constants.product_image_quality', 82));
                $contents = ob_get_clean();

                if (! $encoded || $contents === false) {
                    throw new RuntimeException('No se pudo procesar la imagen del producto.');
                }

                $filename = Str::random(40).'.webp';
                $path = $this->directory().'/'.$filename;

                if (! Storage::disk(config('filesystems.default'))->put($path, $contents)) {
                    throw new RuntimeException('No se pudo guardar la imagen del producto.');
                }

                return $filename;
            } finally {
                imagedestroy($image);
            }
        } finally {
            imagedestroy($source);
        }
    }

    public function delete(?string $filename): void
    {
        if (empty($filename) || filter_var($filename, FILTER_VALIDATE_URL)) {
            return;
        }

        Storage::disk(config('filesystems.default'))->delete($this->directory().'/'.basename($filename));
    }

    private function decode(UploadedFile $file): GdImage
    {
        $contents = file_get_contents($file->getRealPath());
        $image = $contents === false ? false : @imagecreatefromstring($contents);

        if (! $image instanceof GdImage) {
            throw new RuntimeException('El archivo seleccionado no contiene una imagen válida.');
        }

        return $image;
    }

    private function applyExifOrientation(GdImage $image, UploadedFile $file): GdImage
    {
        if ($file->getMimeType() !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $metadata = @exif_read_data($file->getRealPath());
        $orientation = (int) ($metadata['Orientation'] ?? 1);

        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, in_array($orientation, [2, 5], true) ? IMG_FLIP_HORIZONTAL : IMG_FLIP_VERTICAL);
        }

        $angle = match ($orientation) {
            3 => 180,
            5, 6 => -90,
            7, 8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);
        if (! $rotated instanceof GdImage) {
            throw new RuntimeException('No se pudo corregir la orientación de la imagen.');
        }

        imagedestroy($image);

        return $rotated;
    }

    private function resize(GdImage $source): GdImage
    {
        $width = imagesx($source);
        $height = imagesy($source);
        $maximum = max(1, (int) config('constants.product_image_max_dimension', 1200));
        $scale = min(1, $maximum / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));
        $target = imagecreatetruecolor($targetWidth, $targetHeight);

        if (! $target instanceof GdImage) {
            throw new RuntimeException('No se pudo preparar la imagen del producto.');
        }

        imagealphablending($target, false);
        imagesavealpha($target, true);
        $transparent = imagecolorallocatealpha($target, 0, 0, 0, 127);
        imagefill($target, 0, 0, $transparent);

        if (! imagecopyresampled(
            $target,
            $source,
            0,
            0,
            0,
            0,
            $targetWidth,
            $targetHeight,
            $width,
            $height
        )) {
            imagedestroy($target);
            throw new RuntimeException('No se pudo redimensionar la imagen del producto.');
        }

        return $target;
    }

    private function directory(): string
    {
        return trim((string) config('constants.product_img_path', 'img'), '/');
    }
}
