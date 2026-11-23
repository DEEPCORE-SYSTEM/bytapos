<?php

namespace Modules\Ai\Utils;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Str;
use Modules\Ai\Entities\AiVisionAnalysis;
use Modules\Repair\Entities\JobSheet;

class VisionAnalysisUtil
{
    public function __construct(protected AiUtil $aiUtil, protected AiProviderClient $providerClient)
    {
    }

    public function analyzeJobSheet(JobSheet $jobSheet, User $user, ?string $promptOverride = null): AiVisionAnalysis
    {
        $settings = $this->aiUtil->getSettings((int) $jobSheet->business_id);
        $imagePaths = $this->collectImagePaths($jobSheet);

        if (empty($imagePaths)) {
            return $this->storeFailedAnalysis($jobSheet, $user, __('ai::lang.no_job_sheet_images'), $promptOverride, $imagePaths, $settings);
        }

        $prompt = $this->buildAgriculturalPrompt($settings, $promptOverride);
        $result = $this->providerClient->analyzeVision(
            $settings,
            $prompt,
            array_values($imagePaths),
            [],
            'agricultural_quality'
        );

        $rawAnalysis = $result['analysis'] ?? __('ai::lang.vision_runtime_error');
        $status = $result['status'] ?? 'failed';

        $parsed = $this->parseAgriculturalJson($rawAnalysis);
        $displayAnalysis = $rawAnalysis;
        $machinery = [];

        if ($parsed !== null) {
            if (! empty($parsed['rechazar'])) {
                $status = 'rejected';
                $displayAnalysis = $parsed['razon_rechazo'] ?? __('ai::lang.vision_runtime_error');
            } else {
                $displayAnalysis = $this->formatAgriculturalAnalysis($parsed);
                $machinery = $this->fetchRecommendedMachinery(
                    (int) $jobSheet->business_id,
                    (string) ($parsed['producto_identificado'] ?? ''),
                    (array) ($parsed['procesos_recomendados'] ?? [])
                );
            }
        }

        return AiVisionAnalysis::create([
            'business_id' => $jobSheet->business_id,
            'notable_type' => JobSheet::class,
            'notable_id' => $jobSheet->id,
            'source_context' => 'agricultural_quality',
            'provider' => $result['provider'] ?? ($settings['vision_provider'] ?? 'openai'),
            'model' => $result['model'] ?? ($settings['vision_model'] ?? null),
            'status' => $status,
            'prompt' => $prompt,
            'image_paths' => array_values($imagePaths),
            'analysis' => $displayAnalysis,
            'runtime_meta' => array_merge((array) ($result['inputs'] ?? []), ['machinery' => $machinery]),
            'created_by' => $user->id,
        ]);
    }

    public function collectImagePaths(JobSheet $jobSheet): array
    {
        return $jobSheet->media
            ->map(function ($media) {
                return $media->display_path ?? null;
            })
            ->filter(function ($path) {
                if (empty($path) || ! is_file($path)) {
                    return false;
                }

                $extension = Str::lower(pathinfo($path, PATHINFO_EXTENSION));

                return in_array($extension, ['jpg', 'jpeg', 'png', 'bmp', 'webp'], true);
            })
            ->values()
            ->all();
    }

    protected function storeFailedAnalysis(JobSheet $jobSheet, User $user, string $message, ?string $prompt, array $imagePaths, array $settings): AiVisionAnalysis
    {
        return AiVisionAnalysis::create([
            'business_id' => $jobSheet->business_id,
            'notable_type' => JobSheet::class,
            'notable_id' => $jobSheet->id,
            'source_context' => 'repair_job_sheet',
            'provider' => $settings['vision_provider'] ?? 'openai',
            'model' => $settings['vision_model'] ?? null,
            'status' => 'failed',
            'prompt' => $prompt,
            'image_paths' => array_values($imagePaths),
            'analysis' => $message,
            'runtime_meta' => ['error' => $message],
            'created_by' => $user->id,
        ]);
    }

    protected function buildAgriculturalPrompt(array $settings, ?string $promptOverride = null): string
    {
        $extra = '';
        if (! empty($settings['vision_use_cases'])) {
            $extra .= "\nContexto del negocio: " . trim((string) $settings['vision_use_cases']);
        }
        if (! empty($promptOverride)) {
            $extra .= "\nInstruccion adicional: " . trim($promptOverride);
        }

        return <<<PROMPT
Eres un experto en control de calidad de granos agricolas (cafe y cacao).
Analiza la imagen y responde UNICAMENTE con un objeto JSON valido, sin texto fuera del JSON, sin bloques markdown.

PASO 1 - Identificacion:
Determina si la imagen muestra cafe (verde, pergamino, lavado, tostado) o cacao (baba, fermentado, seco) u otro producto.
Si NO es un grano agricola de cafe o cacao, pon "rechazar": true y explica en "razon_rechazo".

PASO 2 - Analisis de calidad (solo si no rechazas):
Evalua humedad, limpieza, defectos visibles, color y estado general.

PASO 3 - Procesos recomendados (solo si no rechazas):
Indica que procesos necesita el lote segun lo observado. Usa SOLO estos valores exactos:
despulpado, lavado, secado, trillado, clasificacion_tamano, clasificacion_optica, tostado, molienda, fermentacion, descascarillado, empacado$extra

Formato de respuesta JSON:
{
  "producto_identificado": "cafe_verde|cafe_pergamino|cafe_lavado|cafe_tostado|cacao_baba|cacao_fermentado|cacao_seco|otro",
  "rechazar": false,
  "razon_rechazo": null,
  "humedad": "excesiva|alta|normal|baja|seco",
  "limpieza": "sucio|con_impurezas|moderado|limpio",
  "defectos": ["lista de defectos observados"],
  "color": "descripcion breve del color",
  "observaciones": "descripcion detallada de lo visible",
  "estado_general": "malo|regular|bueno",
  "procesos_recomendados": ["proceso1", "proceso2"]
}
PROMPT;
    }

    private function parseAgriculturalJson(string $rawText): ?array
    {
        $text = trim($rawText);
        // Strip markdown code blocks if present
        $text = preg_replace('/^```(?:json)?\s*/i', '', $text);
        $text = preg_replace('/\s*```$/', '', $text);

        $data = json_decode(trim($text), true);
        return is_array($data) ? $data : null;
    }

    private function formatAgriculturalAnalysis(array $parsed): string
    {
        $lines = [];
        $labels = [
            'cafe_verde' => 'Café Verde', 'cafe_pergamino' => 'Café Pergamino',
            'cafe_lavado' => 'Café Lavado', 'cafe_tostado' => 'Café Tostado',
            'cacao_baba' => 'Cacao en Baba', 'cacao_fermentado' => 'Cacao Fermentado',
            'cacao_seco' => 'Cacao Seco',
        ];

        $producto = $parsed['producto_identificado'] ?? 'desconocido';
        $lines[] = '=== ANÁLISIS DE CALIDAD ===';
        $lines[] = 'Producto: ' . ($labels[$producto] ?? ucfirst(str_replace('_', ' ', $producto)));
        $lines[] = 'Estado general: ' . ucfirst($parsed['estado_general'] ?? '--');
        $lines[] = 'Humedad: ' . ucfirst($parsed['humedad'] ?? '--');
        $lines[] = 'Limpieza: ' . ucfirst($parsed['limpieza'] ?? '--');
        $lines[] = 'Color: ' . ($parsed['color'] ?? '--');

        if (! empty($parsed['defectos'])) {
            $lines[] = '';
            $lines[] = 'Defectos detectados:';
            foreach ((array) $parsed['defectos'] as $d) {
                $lines[] = '  - ' . $d;
            }
        }

        if (! empty($parsed['observaciones'])) {
            $lines[] = '';
            $lines[] = 'Observaciones: ' . $parsed['observaciones'];
        }

        if (! empty($parsed['procesos_recomendados'])) {
            $lines[] = '';
            $lines[] = 'Procesos recomendados: ' . implode(', ', (array) $parsed['procesos_recomendados']);
        }

        return implode("\n", $lines);
    }

    private function fetchRecommendedMachinery(int $businessId, string $productType, array $processes): array
    {
        $keywordMap = [
            'despulpado'           => ['Despulpadora', 'Desmucilaginadora'],
            'lavado'               => ['Lavadora', 'Desmucilaginadora', 'Zaranda'],
            'secado'               => ['Secadora'],
            'trillado'             => ['Trilladora', 'Piladora', 'Catadora', 'Venteadora'],
            'clasificacion_tamano' => ['Clasificadora', 'Zaranda'],
            'clasificacion_optica' => ['Óptica', 'Optica'],
            'tostado'              => ['Tostadora'],
            'molienda'             => ['Molino'],
            'fermentacion'         => ['Ferment', 'Cajón', 'Cajon'],
            'descascarillado'      => ['Descascarilladora', 'Quebradora'],
            'empacado'             => ['Empacadora', 'Balanza', 'Cosedora'],
        ];

        $searchTerms = [];
        foreach ($processes as $proc) {
            if (isset($keywordMap[$proc])) {
                $searchTerms = array_merge($searchTerms, $keywordMap[$proc]);
            }
        }

        if (empty($searchTerms)) {
            return [];
        }

        return Product::where('business_id', $businessId)
            ->where('status', 'active')
            ->where(function ($q) use ($searchTerms) {
                foreach ($searchTerms as $term) {
                    $q->orWhere('name', 'like', '%' . $term . '%');
                }
            })
            ->with('category')
            ->select('id', 'name', 'sku', 'category_id', 'sell_price_inc_tax', 'image')
            ->orderBy('name')
            ->get()
            ->map(fn ($p) => [
                'id'       => $p->id,
                'name'     => $p->name,
                'sku'      => $p->sku,
                'category' => optional($p->category)->name,
                'price'    => $p->sell_price_inc_tax,
            ])
            ->toArray();
    }
}
