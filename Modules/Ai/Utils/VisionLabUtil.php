<?php

namespace Modules\Ai\Utils;

use App\Models\Business;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\Ai\Entities\AiVisionAnalysis;

class VisionLabUtil
{
    public function __construct(protected AiUtil $aiUtil, protected AiProviderClient $providerClient)
    {
    }

    public function analyzeUpload(
        int $businessId,
        ?User $user,
        UploadedFile $image,
        ?string $promptOverride = null,
        ?string $useCase = null,
        string $sourceContext = 'ai_module_lab'
    ): AiVisionAnalysis {
        $settings = $this->aiUtil->getSettings($businessId);
        $relativePath = $image->store("ai/vision/{$businessId}/uploads", 'local');
        $absolutePath = Storage::disk('local')->path($relativePath);
        $isStorefront = $sourceContext === 'ecommerce_storefront';
        $catalogContext = $isStorefront ? $this->buildCatalogContext($businessId) : '';
        $prompt = $this->buildPrompt($settings, $useCase, $promptOverride, $isStorefront, $catalogContext);

        if (empty($settings['vision_enabled'])) {
            return $this->storeFailedAnalysis(
                $businessId,
                $user,
                $prompt,
                [$relativePath],
                $settings,
                __('ai::lang.vision_not_enabled'),
                [],
                $sourceContext
            );
        }

        $result = $this->providerClient->analyzeVision(
            $settings,
            $prompt,
            [$absolutePath],
            [],
            $useCase ?: 'ai_module_lab'
        );

        $rawAnalysis = $result['analysis'] ?? __('ai::lang.vision_runtime_error');
        $displayAnalysis = $rawAnalysis;
        $structured = [];

        if ($isStorefront) {
            $parsed = $this->parseStructuredVisionResponse($rawAnalysis);
            if ($parsed !== null) {
                $displayAnalysis = $parsed['resumen'] ?? $rawAnalysis;
                $structured = $parsed;
            }
        }

        return AiVisionAnalysis::create([
            'business_id' => $businessId,
            'notable_type' => Business::class,
            'notable_id' => $businessId,
            'source_context' => $sourceContext,
            'provider' => $result['provider'] ?? ($settings['vision_provider'] ?? 'openai'),
            'model' => $result['model'] ?? ($settings['vision_model'] ?? null),
            'status' => $result['status'] ?? 'failed',
            'prompt' => $prompt,
            'image_paths' => [$relativePath],
            'analysis' => $displayAnalysis,
            'runtime_meta' => array_merge((array) ($result['inputs'] ?? []), [
                'storage_disk' => 'local',
                'stored_relative_path' => $relativePath,
                'original_name' => $image->getClientOriginalName(),
                'structured' => $structured,
            ]),
            'created_by' => optional($user)->id,
        ]);
    }

    private function buildPrompt(array $settings, ?string $useCase = null, ?string $promptOverride = null, bool $structured = false, string $catalogContext = ''): string
    {
        if ($structured) {
            $extra = '';
            if (! empty($settings['vision_use_cases'])) {
                $extra .= "\nContexto del negocio: " . trim((string) $settings['vision_use_cases']);
            }
            if (! empty($useCase)) {
                $extra .= "\nTipo de análisis: " . trim((string) $useCase);
            }
            if (! empty($promptOverride)) {
                $extra .= "\nInstrucción adicional: " . trim((string) $promptOverride);
            }
            if ($catalogContext !== '') {
                $extra .= "\n\n" . $catalogContext;
            }

            return <<<PROMPT
Eres un asesor comercial y técnico experto de la tienda online. Tu objetivo no es solo describir la foto: debes ayudar al cliente a identificar el producto, repuesto, pieza o requerimiento observado y recomendar opciones compatibles disponibles en nuestra tienda.
Analiza únicamente lo visible y responde ÚNICAMENTE con un objeto JSON válido, sin markdown ni texto fuera del JSON.{$extra}

{
  "producto_identificado": "nombre descriptivo del producto, pieza o artículo observado|no_identificado",
  "etapa_actual": "categoría, tipo o condición visible del artículo",
  "resumen": "diagnóstico breve de 1-2 oraciones centrado en el producto, su estado visible y cómo atender la necesidad del cliente",
  "estado": "bueno|regular|malo|desgastado|requiere_reemplazo|no_aplica",
  "hallazgos": [
    "observación visible concreta 1",
    "observación visible concreta 2"
  ],
  "procesos_recomendados": ["acción o proceso recomendado 1", "acción o proceso recomendado 2"],
  "recomendaciones": [
    "acción práctica y breve basada en lo observado"
  ],
  "buscar_productos": ["nombre exacto del producto de la tienda 1", "nombre exacto del producto de la tienda 2"],
  "pregunta_asistente": "una sola pregunta útil para precisar modelo, especificación o requerimiento antes de realizar la compra"
}

Reglas:
- Identifica el producto, pieza, insumo o servicio según el contexto de la tienda y la lista de productos proporcionada.
- Ordena "procesos_recomendados" según la mejor secuencia de atención, uso, instalación o reemplazo.
- No inventes especificaciones técnicas, marcas ni compatibilidades que la foto no permita comprobar.
- "buscar_productos" debe usar EXACTAMENTE nombres presentes en la lista de productos de la tienda. Elige hasta 3 productos adecuados; nunca inventes productos.
- Si la imagen no permite identificar ningún producto, pieza o muestra relevante, usa "no_identificado", deja procesos y productos vacíos, y pide amablemente otra imagen más clara en "pregunta_asistente".
- Mantén todo corto, claro y comercial; no menciones modelos, API, tecnología ni funcionamiento interno.
PROMPT;
        }

        $parts = [
            'Eres un analista visual operativo dentro del modulo IA de Laravel.',
            'Analiza solo lo que sea visible en la imagen. No inventes datos no observables.',
            'Responde con estas secciones: Observaciones, Hallazgos relevantes, Riesgos o defectos, Recomendaciones, Nivel de confianza.',
        ];

        if (! empty($settings['vision_use_cases'])) {
            $parts[] = 'Casos de uso configurados: ' . trim((string) $settings['vision_use_cases']);
        }
        if (! empty($useCase)) {
            $parts[] = 'Caso de uso solicitado: ' . trim((string) $useCase);
        }
        if (! empty($promptOverride)) {
            $parts[] = 'Contexto adicional del operador: ' . trim((string) $promptOverride);
        }

        return implode("\n", $parts);
    }

    private function buildCatalogContext(int $businessId): string
    {
        $hasDeletedAt = Schema::hasColumn('products', 'deleted_at');

        $query = DB::table('products')
            ->where('business_id', $businessId)
            ->where('is_inactive', 0);

        if ($hasDeletedAt) {
            $query->whereNull('deleted_at');
        }

        $rows = $query->select('name')->orderBy('name')->limit(60)->get();

        if ($rows->isEmpty()) {
            return '';
        }

        $lines = ['CATÁLOGO DE PRODUCTOS DISPONIBLES (usa estos nombres exactos en "buscar_productos"):'];
        foreach ($rows as $row) {
            $lines[] = '- ' . $row->name;
        }

        return implode("\n", $lines);
    }

    private function parseStructuredVisionResponse(string $raw): ?array
    {
        $text = trim($raw);
        $text = preg_replace('/^```(?:json)?\s*/i', '', $text);
        $text = preg_replace('/\s*```$/', '', $text);
        $data = json_decode(trim($text), true);

        return is_array($data) && isset($data['resumen']) ? $data : null;
    }

    private function storeFailedAnalysis(
        int $businessId,
        ?User $user,
        ?string $prompt,
        array $imagePaths,
        array $settings,
        string $message,
        array $runtimeMeta = [],
        string $sourceContext = 'ai_module_lab'
    ): AiVisionAnalysis {
        return AiVisionAnalysis::create([
            'business_id' => $businessId,
            'notable_type' => Business::class,
            'notable_id' => $businessId,
            'source_context' => $sourceContext,
            'provider' => $settings['vision_provider'] ?? 'openai',
            'model' => $settings['vision_model'] ?? null,
            'status' => 'failed',
            'prompt' => $prompt,
            'image_paths' => array_values($imagePaths),
            'analysis' => $message,
            'runtime_meta' => array_merge(['error' => $message], $runtimeMeta),
            'created_by' => optional($user)->id,
        ]);
    }
}
