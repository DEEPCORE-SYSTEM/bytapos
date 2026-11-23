<?php

namespace Tests\Unit;

use App\Services\ProductImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductImageServiceTest extends TestCase
{
    public function test_it_resizes_and_converts_product_images_to_webp(): void
    {
        Storage::fake('local');
        config([
            'app.env' => 'testing',
            'filesystems.default' => 'local',
            'constants.product_img_path' => 'img',
            'constants.product_image_max_dimension' => 1200,
            'constants.product_image_quality' => 82,
        ]);

        $filename = app(ProductImageService::class)->store(
            UploadedFile::fake()->image('producto.jpg', 2400, 1600)
        );

        $this->assertNotNull($filename);
        $this->assertStringEndsWith('.webp', $filename);
        Storage::disk('local')->assertExists('img/'.$filename);

        [$width, $height, $type] = getimagesize(Storage::disk('local')->path('img/'.$filename));
        $this->assertSame(1200, $width);
        $this->assertSame(800, $height);
        $this->assertSame(IMAGETYPE_WEBP, $type);
    }

    public function test_it_does_not_enlarge_small_images(): void
    {
        Storage::fake('local');
        config([
            'app.env' => 'testing',
            'filesystems.default' => 'local',
            'constants.product_img_path' => 'img',
            'constants.product_image_max_dimension' => 1200,
        ]);

        $filename = app(ProductImageService::class)->store(
            UploadedFile::fake()->image('producto.png', 400, 300)
        );

        [$width, $height] = getimagesize(Storage::disk('local')->path('img/'.$filename));
        $this->assertSame(400, $width);
        $this->assertSame(300, $height);
    }

    public function test_it_deletes_only_the_requested_product_image(): void
    {
        Storage::fake('local');
        config([
            'filesystems.default' => 'local',
            'constants.product_img_path' => 'img',
        ]);
        Storage::disk('local')->put('img/producto.webp', 'image');
        Storage::disk('local')->put('img/conservar.webp', 'image');

        app(ProductImageService::class)->delete('../producto.webp');

        Storage::disk('local')->assertMissing('img/producto.webp');
        Storage::disk('local')->assertExists('img/conservar.webp');
    }
}
