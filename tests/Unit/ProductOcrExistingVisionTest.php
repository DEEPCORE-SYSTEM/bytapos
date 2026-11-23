<?php

namespace Tests\Unit;

use Illuminate\Http\UploadedFile;
use Modules\Ai\Utils\AiProviderClient;
use Modules\Ai\Utils\AiUtil;
use Modules\ProductOcr\Services\LabelAnalyzer;
use Tests\TestCase;

class ProductOcrExistingVisionTest extends TestCase
{
    public function test_ocr_uses_existing_vision_when_gemini_key_is_absent(): void
    {
        config()->set('productocr.gemini_key', null);
        $this->mock(AiUtil::class)->shouldReceive('getSettings')->once()->with(7)->andReturn(['vision_provider' => 'openai']);
        $this->mock(AiProviderClient::class)->shouldReceive('analyzeVision')->once()
            ->withArgs(fn ($settings, $prompt, $paths, $urls, $useCase) =>
                $settings['vision_provider'] === 'openai' && count($paths) === 1 && is_file($paths[0]) && $useCase === 'product_label_ocr')
            ->andReturn(['status' => 'ok', 'analysis' => '{"name":"Teclado","price":38,"brand":null}']);

        $file = UploadedFile::fake()->image('etiqueta.jpg');
        $data = app(LabelAnalyzer::class)->analyze($file, 7);

        $this->assertSame('Teclado', $data['name']);
        $this->assertSame(38, $data['price']);
    }
}
