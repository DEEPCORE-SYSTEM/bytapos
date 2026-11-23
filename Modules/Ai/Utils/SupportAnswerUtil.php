<?php

namespace Modules\Ai\Utils;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Ai\Entities\AiKnowledgeDocument;

class SupportAnswerUtil
{
    public function __construct(protected AiUtil $aiUtil, protected AiProviderClient $providerClient)
    {
    }

    public function answer(int $businessId, string $question, array $conversation = [], string $mode = 'chatbot', ?string $customerName = null): array
    {
        $settings = $this->aiUtil->getSettings($businessId);

        $knowledgeMatches = $this->rankKnowledgeDocuments($businessId, $question);
        $knowledgeContext = $this->buildKnowledgeContext($knowledgeMatches);

        if (!empty($customerName)) {
            $firstName = explode(' ', trim($customerName))[0];
            $customerInstruction = "El cliente actual se llama \"{$customerName}\" (primer nombre: \"{$firstName}\"). En tus respuestas, saluda y dirígete al cliente SIEMPRE llamándolo por su nombre de forma cercana, respetuosa y amable (por ejemplo: \"Hola {$firstName}, ...\").";
            $knowledgeContext = $knowledgeContext !== ''
                ? $customerInstruction . "\n\n" . $knowledgeContext
                : $customerInstruction;
        }

        // El inventario solo aplica al chatbot; soporte usa únicamente la base documental
        if ($mode === 'chatbot') {
            $inventoryContext = $this->buildInventoryContext($businessId);
            if ($inventoryContext !== '') {
                $knowledgeContext = $knowledgeContext !== ''
                    ? $knowledgeContext . "\n\n" . $inventoryContext
                    : $inventoryContext;
            }
        }

        $hasCredentials = trim((string) ($settings['openai_api_key'] ?? config('services.openai.api_key', ''))) !== '';

        if (empty($settings['support_enabled']) && ! $hasCredentials) {
            return $this->buildFallbackResponse(
                $settings,
                $question,
                $knowledgeMatches,
                'support_disabled',
                __('ai::lang.support_disabled_message')
            );
        }

        $settings = $this->resolveActiveProvider($settings);

        $providerResult = $this->providerClient->answerSupport(
            $settings,
            $question,
            $knowledgeContext,
            $conversation,
            $mode
        );

        $rawAnswer = trim((string) ($providerResult['answer'] ?? ''));
        ['message' => $answer, 'action' => $action] = $this->parseStructuredResponse($rawAnswer);

        if (($providerResult['status'] ?? '') === 'ok' && $answer !== '') {
            return [
                'status' => (string) ($providerResult['status'] ?? 'ok'),
                'provider' => (string) ($providerResult['provider'] ?? ($settings['support_provider'] ?? 'openai')),
                'model' => (string) ($providerResult['model'] ?? ($settings['support_model'] ?? '')),
                'answer' => $answer,
                'action' => $action,
                'details' => array_merge((array) ($providerResult['details'] ?? []), [
                    'documents_used' => count($knowledgeMatches),
                    'question' => $question,
                ]),
            ];
        }

        return $this->buildFallbackResponse(
            array_merge($settings, [
                'support_provider' => $providerResult['provider'] ?? ($settings['support_provider'] ?? 'openai'),
                'support_model' => $providerResult['model'] ?? ($settings['support_model'] ?? ''),
            ]),
            $question,
            $knowledgeMatches,
            (string) ($providerResult['status'] ?? 'provider_error'),
            $answer !== '' ? $answer : __('ai::lang.support_runtime_error')
        );
    }

    private function resolveActiveProvider(array $settings): array
    {
        $settings['support_provider'] = 'openai';

        return $settings;
    }

    private function rankKnowledgeDocuments(int $businessId, string $question): array
    {
        $normalized = $this->normalizeForSearch($question);

        $keywords = collect(preg_split('/[^[:alnum:]]+/u', $normalized) ?: [])
            ->map(fn ($term) => trim($term))
            ->filter(fn ($term) => $term !== ''
                && Str::length($term) >= 3
                && ! in_array($term, $this->spanishStopWords(), true))
            ->unique()
            ->values();

        // Stems: first 5 chars of words with 6+ chars (captura variantes morfológicas)
        $stems = $keywords
            ->filter(fn ($term) => Str::length($term) >= 6)
            ->map(fn ($term) => Str::substr($term, 0, 5))
            ->unique()
            ->values();

        $documents = AiKnowledgeDocument::forBusiness($businessId)
            ->whereIn('scope', ['support', 'both'])
            ->where('status', 'ready')
            ->get();

        return $documents
            ->map(function ($document) use ($keywords, $stems) {
                $haystack = [
                    'title'            => $this->normalizeForSearch((string) $document->title),
                    'tags'             => $this->normalizeForSearch((string) $document->tags),
                    'source_reference' => $this->normalizeForSearch((string) $document->source_reference),
                    'content'          => $this->normalizeForSearch((string) $document->content),
                ];

                $score = 0;

                foreach ($keywords as $keyword) {
                    if (Str::contains($haystack['title'], $keyword))            { $score += 6; }
                    if (Str::contains($haystack['tags'], $keyword))             { $score += 4; }
                    if (Str::contains($haystack['source_reference'], $keyword)) { $score += 3; }
                    if (Str::contains($haystack['content'], $keyword))          { $score += 1; }
                }

                // Stem matching con peso menor (evita doble contar si la palabra exacta ya coincidió)
                foreach ($stems as $stem) {
                    if (Str::contains($haystack['title'], $stem))            { $score += 2; }
                    if (Str::contains($haystack['tags'], $stem))             { $score += 2; }
                    if (Str::contains($haystack['source_reference'], $stem)) { $score += 1; }
                    if (Str::contains($haystack['content'], $stem))          { $score += 1; }
                }

                if ($score === 0 && $keywords->isEmpty()) {
                    $score = 1;
                }

                return [
                    'document' => $document,
                    'score'    => $score,
                ];
            })
            ->filter(fn ($item) => $item['score'] > 0)
            ->sortByDesc('score')
            ->take(5)
            ->values()
            ->all();
    }

    private function normalizeForSearch(string $text): string
    {
        $text = Str::lower($text);
        $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
        return $text;
    }

    private function spanishStopWords(): array
    {
        return [
            'que', 'con', 'una', 'uno', 'los', 'las', 'del', 'por', 'las',
            'para', 'pero', 'mas', 'sus', 'hay', 'ser', 'fue', 'era', 'son',
            'han', 'hoy', 'muy', 'sin', 'nos', 'les', 'ese', 'esa', 'eso',
            'cuando', 'donde', 'quien', 'cual', 'cuanto', 'desde', 'hasta',
            'sobre', 'entre', 'hacia', 'durante', 'segun', 'ante', 'bajo',
            'quiero', 'necesito', 'tengo', 'puedo', 'debo', 'puede', 'tiene',
            'queria', 'quisiera', 'favor', 'hola', 'gracias', 'buenas',
            'estoy', 'esta', 'este', 'esto', 'como', 'bien', 'mal', 'vez',
        ];
    }

    private function isSupportManualQuestion(string $question): bool
    {
        $q = Str::lower(trim($question));
        if ($q === '') {
            return false;
        }

        $supportTerms = [
            'soporte', 'manual', 'ayuda', 'error', 'falla', 'incidencia', 'problema',
            'configurar', 'configuracion', 'procedimiento', 'paso', 'como',
            'instalar', 'instalacion', 'equipo', 'maquina', 'maquinaria', 'servicio', 'producto', 'articulo', 'accesorio', 'repuesto',
            'mantenimiento', 'reparar', 'revision', 'diagnostico', 'operacion',
            'encender', 'apagar', 'montaje', 'conexion', 'calibrar',
            'factura', 'venta', 'compra', 'inventario', 'stock', 'pos',
            'usuario', 'permiso', 'modulo', 'sistema',
        ];

        foreach ($supportTerms as $term) {
            if (Str::contains($q, $term)) {
                return true;
            }
        }

        return false;
    }

    private function buildKnowledgeContext(array $knowledgeMatches): string
    {
        return collect($knowledgeMatches)
            ->map(function ($match, $index) {
                $document = $match['document'];
                $parts = [
                    ($index + 1) . '. ' . trim((string) $document->title),
                ];

                if (! empty($document->tags)) {
                    $parts[] = 'Etiquetas: ' . trim((string) $document->tags);
                }

                if (! empty($document->source_reference)) {
                    $parts[] = 'Referencia: ' . trim((string) $document->source_reference);
                }

                if (! empty($document->content)) {
                    $parts[] = 'Contenido: ' . Str::limit(trim(strip_tags((string) $document->content)), 1200, '...');
                }

                return implode("\n", $parts);
            })
            ->implode("\n\n");
    }

    private function parseStructuredResponse(string $rawAnswer): array
    {
        $jsonStr = trim($rawAnswer, "\xEF\xBB\xBF \t\n\r\0\x0B");

        // Strip markdown code fences if the model wrapped the JSON
        if (preg_match('/```(?:json)?\s*([\s\S]*?)\s*```/i', $rawAnswer, $m)) {
            $jsonStr = trim($m[1]);
        }

        $decoded = $this->decodeStructuredJson($jsonStr);

        // Also tolerate a short explanation before or after the JSON object.
        if (! is_array($decoded)) {
            $jsonObject = $this->extractFirstJsonObject($jsonStr);
            if ($jsonObject !== null) {
                $decoded = $this->decodeStructuredJson($jsonObject);
            }
        }

        if (is_array($decoded) && array_key_exists('message', $decoded)) {
            $message = trim((string) ($decoded['message'] ?? ''));
            $action = $decoded['action'] ?? null;

            if (! is_array($action) || empty($action['type'])) {
                $action = null;
            }

            return ['message' => $message !== '' ? $message : $rawAnswer, 'action' => $action];
        }

        return ['message' => $rawAnswer, 'action' => null];
    }

    private function decodeStructuredJson(string $value): mixed
    {
        $decoded = json_decode(trim($value), true, 512, JSON_INVALID_UTF8_SUBSTITUTE);

        // Some providers return the JSON object encoded inside a JSON string.
        if (is_string($decoded)) {
            $decoded = json_decode(trim($decoded), true, 512, JSON_INVALID_UTF8_SUBSTITUTE);
        }

        return $decoded;
    }

    private function extractFirstJsonObject(string $value): ?string
    {
        $start = strpos($value, '{');
        if ($start === false) {
            return null;
        }

        $depth = 0;
        $insideString = false;
        $escaped = false;
        $length = strlen($value);

        for ($index = $start; $index < $length; $index++) {
            $character = $value[$index];

            if ($insideString) {
                if ($escaped) {
                    $escaped = false;
                } elseif ($character === '\\') {
                    $escaped = true;
                } elseif ($character === '"') {
                    $insideString = false;
                }
                continue;
            }

            if ($character === '"') {
                $insideString = true;
            } elseif ($character === '{') {
                $depth++;
            } elseif ($character === '}') {
                $depth--;
                if ($depth === 0) {
                    return substr($value, $start, $index - $start + 1);
                }
            }
        }

        return null;
    }

    private function buildInventoryContext(int $businessId): string
    {
        $hasProductsDeletedAt = Schema::hasColumn('products', 'deleted_at');
        $hasVariationsDeletedAt = Schema::hasColumn('variations', 'deleted_at');

        $query = DB::table('products as p')
            ->leftJoin('categories as cat', 'cat.id', '=', 'p.category_id')
            ->leftJoin('variations as v', function ($join) use ($hasVariationsDeletedAt) {
                $join->on('v.product_id', '=', 'p.id');
                if ($hasVariationsDeletedAt) {
                    $join->whereNull('v.deleted_at');
                }
            })
            ->leftJoin('variation_location_details as vld', 'vld.variation_id', '=', 'v.id')
            ->where('p.business_id', $businessId)
            ->where('p.is_inactive', 0);

        if ($hasProductsDeletedAt) {
            $query->whereNull('p.deleted_at');
        }

        $rows = $query
            ->groupBy('p.id', 'p.name', 'p.sku', 'cat.name', 'p.enable_stock')
            ->select([
                'p.name',
                'p.sku',
                'p.enable_stock',
                'cat.name as category_name',
                DB::raw('MIN(v.sell_price_inc_tax) as min_price'),
                DB::raw('SUM(vld.qty_available) as total_stock'),
            ])
            ->orderBy('p.name')
            ->limit(50)
            ->get();

        if ($rows->isEmpty()) {
            return '';
        }

        $lines = ['PRODUCTOS DEL CATÁLOGO:'];
        foreach ($rows as $row) {
            $stock = $row->enable_stock ? (float) $row->total_stock : null;
            $inStock = $stock === null || $stock > 0;
            $stockLabel = $inStock ? 'En stock' : 'Sin stock';
            if ($stock !== null) {
                $stockLabel .= ' (' . number_format($stock, 0) . ' u.)';
            }
            $price = $row->min_price !== null ? 'desde ' . number_format((float) $row->min_price, 2) : 'precio a consultar';
            $cat = $row->category_name ?: 'General';
            $lines[] = "- {$row->name} | SKU: {$row->sku} | Cat: {$cat} | {$price} | {$stockLabel}";
        }

        return implode("\n", $lines);
    }

    private function buildFallbackResponse(
        array $settings,
        string $question,
        array $knowledgeMatches,
        string $reason,
        string $message
    ): array {
        $lines = [$message];

        if (! empty($knowledgeMatches)) {
            $lines[] = '';
            $lines[] = __('ai::lang.support_fallback_intro');

            foreach ($knowledgeMatches as $match) {
                $document = $match['document'];
                $snippet = Str::limit(
                    trim(preg_replace('/\s+/', ' ', strip_tags((string) $document->content))),
                    260,
                    '...'
                );

                $lines[] = '- ' . $document->title . ': ' . ($snippet !== '' ? $snippet : __('ai::lang.support_no_knowledge'));
            }
        } else {
            $lines[] = '';
            $lines[] = __('ai::lang.support_no_knowledge');
        }

        if (! empty($settings['support_handoff_channel'])) {
            $lines[] = '';
            $lines[] = __('ai::lang.support_handoff_hint') . ': ' . trim((string) $settings['support_handoff_channel']);
        }

        return [
            'status' => 'fallback',
            'provider' => (string) ($settings['support_provider'] ?? 'openai'),
            'model' => (string) ($settings['support_model'] ?? ''),
            'answer' => implode("\n", $lines),
            'details' => [
                'mode' => 'fallback',
                'reason' => $reason,
                'documents_used' => count($knowledgeMatches),
                'question' => $question,
            ],
        ];
    }
}
