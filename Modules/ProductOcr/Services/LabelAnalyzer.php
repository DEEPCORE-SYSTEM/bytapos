<?php
namespace Modules\ProductOcr\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Modules\Ai\Utils\AiProviderClient;
use Modules\Ai\Utils\AiUtil;

class LabelAnalyzer
{
    public function removeLabel(UploadedFile $image): array
    {
        $key = trim((string) config('productocr.gemini_key'));
        if ($key === '') throw new RuntimeException('Configura GEMINI_API_KEY para editar la imagen.');
        $response = Http::timeout(90)->withHeaders(['x-goog-api-key' => $key])
            ->post('https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode((string) config('productocr.image_model')).':generateContent', [
                'contents' => [['parts' => [
                    ['text' => 'Edita esta foto de producto: elimina solamente la etiqueta blanca adhesiva con texto y codigo de barras, reconstruyendo la superficie cubierta de forma natural. Conserva exactamente el producto, sus colores, forma y encuadre. No agregues texto ni objetos. Devuelve una imagen.'],
                    ['inline_data' => ['mime_type' => $image->getMimeType(), 'data' => base64_encode(file_get_contents($image->getRealPath()))]],
                ]]],
                'generationConfig' => ['responseModalities' => ['TEXT', 'IMAGE']],
            ]);
        if (! $response->successful()) throw new RuntimeException('No se pudo quitar la etiqueta de la imagen.');
        foreach ((array) data_get($response->json(), 'candidates.0.content.parts', []) as $part) {
            $blob = $part['inlineData'] ?? $part['inline_data'] ?? null;
            if (is_array($blob) && str_starts_with((string) ($blob['mimeType'] ?? $blob['mime_type'] ?? ''), 'image/')) {
                return ['mime' => $blob['mimeType'] ?? $blob['mime_type'], 'data' => $blob['data']];
            }
        }
        throw new RuntimeException('Gemini no devolvió una imagen editada.');
    }

    public function analyze(UploadedFile $image, int $businessId): array
    {
        $key = trim((string) config('productocr.gemini_key'));
        if ($key === '') return $this->analyzeWithExistingVision($image, $businessId);
        $model = (string) config('productocr.gemini_model');
        $response = Http::timeout(35)->withHeaders(['x-goog-api-key' => $key])
            ->post('https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode($model).':generateContent', [
                'contents' => [['parts' => [
                    ['text' => 'Lee SOLO datos visibles en esta etiqueta de producto. Devuelve JSON con claves name, sku, brand, unit, category, price. Usa null si no es visible o seguro. El nombre debe ser la descripcion del producto, no el comercio. El SKU solo si sus digitos estan impresos; un lector local decodificara barras sin numero. Precio numerico sin moneda. No inventes marca, unidad ni categoria.'],
                    ['inline_data' => ['mime_type' => $image->getMimeType(), 'data' => base64_encode(file_get_contents($image->getRealPath()))]],
                ]]],
                'generationConfig' => ['responseMimeType' => 'application/json', 'temperature' => 0],
            ]);
        if (! $response->successful()) {
            throw new RuntimeException('No se pudo analizar la etiqueta. Inténtalo de nuevo.');
        }
        $text = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
        $data = json_decode($text, true);
        if (! is_array($data)) throw new RuntimeException('El análisis no devolvió datos válidos.');
        return array_intersect_key($data, array_flip(['name', 'sku', 'brand', 'unit', 'category', 'price']));
    }

    private function analyzeWithExistingVision(UploadedFile $image, int $businessId): array
    {
        if (! class_exists(AiUtil::class)) throw new RuntimeException('No está disponible el proveedor de visión del sistema.');
        $settings = app(AiUtil::class)->getSettings($businessId);
        $result = app(AiProviderClient::class)->analyzeVision(
            $settings,
            'Lee SOLO datos visibles en esta etiqueta de producto. Responde exclusivamente con un objeto JSON de claves name, sku, brand, unit, category y price. Usa null cuando un dato no sea visible o seguro. El nombre es la descripción del producto, no el comercio. El SKU solo si sus dígitos están impresos; las barras se decodifican por separado. Precio numérico sin moneda. No inventes datos.',
            [$image->getRealPath()],
            [],
            'product_label_ocr'
        );
        if (($result['status'] ?? '') !== 'ok') {
            throw new RuntimeException((string) ($result['analysis'] ?? 'No se pudo analizar la etiqueta con la IA configurada.'));
        }
        $raw = trim((string) ($result['analysis'] ?? ''));
        $raw = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $raw);
        $data = json_decode($raw, true);
        if (! is_array($data)) throw new RuntimeException('La IA no devolvió datos válidos para el producto.');
        return array_intersect_key($data, array_flip(['name', 'sku', 'brand', 'unit', 'category', 'price']));
    }
}
