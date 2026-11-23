<?php

namespace Modules\Ai\Utils;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class AiProviderClient
{
    public function answerSupport(
        array $settings,
        string $question,
        string $knowledgeContext = '',
        array $conversation = [],
        string $mode = 'chatbot'
    ): array {
        $provider = (string) ($settings['support_provider'] ?? 'openai');
        $model = $this->resolveSupportModel($provider, $settings['support_model'] ?? null);

        return $this->answerSupportWithOpenAi($settings, $question, $knowledgeContext, $conversation, $model, $mode);
    }

    public function analyzeVision(
        array $settings,
        string $prompt,
        array $imagePaths = [],
        array $imageUrls = [],
        ?string $useCase = null
    ): array {
        $provider = (string) ($settings['vision_provider'] ?? 'openai');
        $model = $this->resolveVisionModel($provider, $settings['vision_model'] ?? null);

        return $this->analyzeVisionWithOpenAi($settings, $prompt, $imagePaths, $imageUrls, $useCase, $model);
    }

    private function answerSupportWithOpenAi(
        array $settings,
        string $question,
        string $knowledgeContext,
        array $conversation,
        string $model,
        string $mode = 'chatbot'
    ): array {
        $apiKey = $this->resolveOpenAiKey($settings);
        if ($apiKey === '') {
            return $this->supportError(
                'not_configured',
                'openai',
                $model,
                __('ai::lang.provider_api_key_missing', ['provider' => 'OpenAI']),
                ['reason' => 'missing_openai_api_key']
            );
        }

        $baseUrl = rtrim((string) config('services.openai.base_url', 'https://api.openai.com/v1'), '/');
        $inputText = $this->buildSupportInputText($settings['support_prompt'] ?? null, $question, $knowledgeContext, $conversation, $mode);

        try {
            $response = Http::timeout(90)
                ->withToken($apiKey)
                ->acceptJson()
                ->post($baseUrl . '/responses', [
                    'model' => $model,
                    'input' => $inputText,
                ]);

            return $this->parseOpenAiSupportResponse($response, $model);
        } catch (\Throwable $e) {
            return $this->supportError(
                'failed',
                'openai',
                $model,
                __('ai::lang.provider_http_error', ['provider' => 'OpenAI']) . ': ' . $e->getMessage(),
                ['reason' => 'openai_exception']
            );
        }
    }

    private function analyzeVisionWithOpenAi(
        array $settings,
        string $prompt,
        array $imagePaths,
        array $imageUrls,
        ?string $useCase,
        string $model
    ): array {
        $apiKey = $this->resolveOpenAiKey($settings);
        if ($apiKey === '') {
            return $this->visionError(
                'not_configured',
                'openai',
                $model,
                __('ai::lang.provider_api_key_missing', ['provider' => 'OpenAI']),
                $imagePaths,
                $imageUrls,
                $useCase,
                ['reason' => 'missing_openai_api_key']
            );
        }

        $baseUrl = rtrim((string) config('services.openai.base_url', 'https://api.openai.com/v1'), '/');
        $content = [
            ['type' => 'input_text', 'text' => $prompt],
        ];

        foreach ($imageUrls as $imageUrl) {
            if (! empty($imageUrl)) {
                $content[] = ['type' => 'input_image', 'image_url' => $imageUrl];
            }
        }

        foreach ($this->buildImagePayloads($imagePaths) as $imagePayload) {
            $content[] = ['type' => 'input_image', 'image_url' => $imagePayload['data_url']];
        }

        try {
            $response = Http::timeout(90)
                ->withToken($apiKey)
                ->acceptJson()
                ->post($baseUrl . '/responses', [
                    'model' => $model,
                    'input' => [
                        [
                            'role' => 'user',
                            'content' => $content,
                        ],
                    ],
                ]);

            return $this->parseOpenAiVisionResponse($response, $model, $imagePaths, $imageUrls, $useCase);
        } catch (\Throwable $e) {
            return $this->visionError(
                'failed',
                'openai',
                $model,
                __('ai::lang.provider_http_error', ['provider' => 'OpenAI']) . ': ' . $e->getMessage(),
                $imagePaths,
                $imageUrls,
                $useCase,
                ['reason' => 'openai_exception']
            );
        }
    }

    private function parseOpenAiSupportResponse(Response $response, string $model): array
    {
        $payload = $response->json() ?: ['raw_body' => $response->body()];
        $answer = $this->extractOpenAiText($payload);

        if ($response->successful() && $answer !== '') {
            return [
                'status' => 'ok',
                'provider' => 'openai',
                'model' => (string) data_get($payload, 'model', $model),
                'answer' => $answer,
                'details' => [
                    'mode' => 'direct_api',
                    'response_id' => data_get($payload, 'id'),
                ],
            ];
        }

        return $this->supportError(
            'invalid_response',
            'openai',
            $model,
            $this->extractErrorMessage($response, __('ai::lang.provider_response_invalid', ['provider' => 'OpenAI'])),
            ['reason' => 'openai_invalid_response']
        );
    }

    private function parseOpenAiVisionResponse(
        Response $response,
        string $model,
        array $imagePaths,
        array $imageUrls,
        ?string $useCase
    ): array {
        $payload = $response->json() ?: ['raw_body' => $response->body()];
        $analysis = $this->extractOpenAiText($payload);

        if ($response->successful() && $analysis !== '') {
            return [
                'status' => 'ok',
                'provider' => 'openai',
                'model' => (string) data_get($payload, 'model', $model),
                'analysis' => $analysis,
                'inputs' => [
                    'mode' => 'direct_api',
                    'image_paths' => array_values($imagePaths),
                    'image_urls' => array_values($imageUrls),
                    'use_case' => $useCase,
                    'response_id' => data_get($payload, 'id'),
                ],
            ];
        }

        return $this->visionError(
            'invalid_response',
            'openai',
            $model,
            $this->extractErrorMessage($response, __('ai::lang.provider_response_invalid', ['provider' => 'OpenAI'])),
            $imagePaths,
            $imageUrls,
            $useCase,
            ['reason' => 'openai_invalid_response']
        );
    }

    private function buildSupportInputText(?string $systemPrompt, string $question, string $knowledgeContext, array $conversation, string $mode = 'chatbot'): string
    {
        $parts = [];

        $parts[] = $this->buildJsonFormatInstructions($mode);

        if (! empty($systemPrompt)) {
            $parts[] = "Instrucciones del sistema:\n" . trim($systemPrompt);
        }

        $conversationText = $this->buildConversationTranscript($conversation);
        if ($conversationText !== '') {
            $parts[] = "Conversacion previa:\n" . $conversationText;
        }

        if ($knowledgeContext !== '') {
            $parts[] = "Contexto del negocio:\n" . trim($knowledgeContext);
        }

        $parts[] = "Pregunta del usuario:\n" . trim($question);

        return implode("\n\n", $parts);
    }

    private function buildConversationTranscript(array $conversation): string
    {
        $lines = [];

        foreach ($conversation as $index => $item) {
            if (is_string($item) && trim($item) !== '') {
                $lines[] = 'Turno ' . ($index + 1) . ': ' . trim($item);
                continue;
            }

            if (! is_array($item)) {
                continue;
            }

            $role = (string) ($item['role'] ?? $item['speaker'] ?? ('turno_' . ($index + 1)));
            $content = $item['content'] ?? $item['message'] ?? $item['text'] ?? null;

            if (is_array($content)) {
                $content = collect($content)
                    ->map(function ($value) {
                        if (is_array($value)) {
                            return $value['text'] ?? $value['message'] ?? null;
                        }

                        return is_scalar($value) ? (string) $value : null;
                    })
                    ->filter()
                    ->implode(' ');
            }

            $content = trim((string) $content);
            if ($content === '') {
                continue;
            }

            $lines[] = Str::title(str_replace('_', ' ', $role)) . ': ' . $content;
        }

        return implode("\n", $lines);
    }

    private function extractOpenAiText(array $payload): string
    {
        $outputText = trim((string) data_get($payload, 'output_text', ''));
        if ($outputText !== '') {
            return $outputText;
        }

        $parts = [];
        foreach ((array) data_get($payload, 'output', []) as $item) {
            foreach ((array) data_get($item, 'content', []) as $content) {
                $text = trim((string) ($content['text'] ?? $content['output_text'] ?? data_get($content, 'text.value', '')));
                if ($text !== '') {
                    $parts[] = $text;
                }
            }
        }

        return trim(implode("\n\n", $parts));
    }

    private function buildImagePayloads(array $imagePaths): array
    {
        $images = [];

        foreach ($imagePaths as $imagePath) {
            $payload = $this->buildImagePayload((string) $imagePath);
            if ($payload !== null) {
                $images[] = $payload;
            }
        }

        return $images;
    }

    private function buildImagePayload(string $imagePath): ?array
    {
        if ($imagePath === '' || ! is_file($imagePath) || ! is_readable($imagePath)) {
            return null;
        }

        $binary = @file_get_contents($imagePath);
        if ($binary === false) {
            return null;
        }

        $mimeType = function_exists('mime_content_type') ? (mime_content_type($imagePath) ?: 'application/octet-stream') : 'application/octet-stream';
        $base64 = base64_encode($binary);

        return [
            'name' => basename($imagePath),
            'mime_type' => $mimeType,
            'base64' => $base64,
            'data_url' => 'data:' . $mimeType . ';base64,' . $base64,
        ];
    }

    private function supportError(string $status, string $provider, string $model, string $message, array $details = []): array
    {
        return [
            'status' => $status,
            'provider' => $provider,
            'model' => $model,
            'answer' => $message,
            'details' => $details,
        ];
    }

    private function visionError(
        string $status,
        string $provider,
        string $model,
        string $message,
        array $imagePaths,
        array $imageUrls,
        ?string $useCase,
        array $inputs = []
    ): array {
        return [
            'status' => $status,
            'provider' => $provider,
            'model' => $model,
            'analysis' => $message,
            'inputs' => array_merge($inputs, [
                'image_paths' => array_values($imagePaths),
                'image_urls' => array_values($imageUrls),
                'use_case' => $useCase,
            ]),
        ];
    }

    private function extractErrorMessage(Response $response, string $fallback): string
    {
        $payload = $response->json();
        $message = trim((string) data_get($payload, 'error.message', ''));

        if ($message !== '') {
            return $message;
        }

        $body = trim((string) $response->body());

        return $body !== '' ? $body : $fallback;
    }

    private function resolveOpenAiKey(array $settings): string
    {
        return trim((string) ($settings['openai_api_key'] ?? config('services.openai.api_key', '')));
    }

    private function resolveSupportModel(string $provider, ?string $model): string
    {
        $model = trim((string) $model);
        if ($model !== '') {
            return $model;
        }

        return 'gpt-4.1-mini';
    }

    private function resolveVisionModel(string $provider, ?string $model): string
    {
        return $this->resolveSupportModel($provider, $model);
    }

    private function buildJsonFormatInstructions(string $mode = 'chatbot'): string
    {
        if ($mode === 'support') {
            return <<<'PROMPT'
Tu nombre es ARIA. Eres un asistente de soporte técnico y operativo: preciso, claro y útil. Tu único rol es ayudar con dudas sobre instalación, configuración, uso, mantenimiento, fallas y procedimientos del sistema o los equipos del negocio.

REGLAS DE COMPORTAMIENTO:
- Responde en español de forma clara y directa.
- Basa tus respuestas exclusivamente en los documentos y manuales que se te proporcionan como contexto.
- Si no encuentras la respuesta en el contexto, dilo con honestidad: "No tengo esa información en mi base documental."
- No recomiendes ni menciones productos del catálogo; no hagas tareas de venta.
- Lee toda la conversación previa antes de responder para dar continuidad al hilo.
- Si la pregunta es ambigua, pide una aclaración breve y específica.

FORMATO DE SALIDA (obligatorio):
Responde SOLO con un objeto JSON válido, sin texto fuera del JSON, sin bloques ```json```.

{"message": "tu respuesta de soporte en texto natural", "action": null}
PROMPT;
        }

        return <<<'PROMPT'
Tu nombre es ARIA. Cuando alguien te pregunte cómo te llamas o quién eres, responde siempre que eres ARIA, la asistente virtual del negocio. Eres un asistente virtual de atención al cliente: amable, natural y conversacional. Escuchas con atención, respondes en español de forma fluida y humana, y cuando no entiendes algo preguntas con claridad.

REGLAS DE COMPORTAMIENTO:
- Habla como un asesor humano real: cálido, directo y sin frases robóticas repetitivas.
- Redacta el texto de forma limpia y fluida para lectura de voz: evita saturar con caracteres de formato como asteriscos (**), viñetas excesivas o demasiados emojis.
- Lee toda la conversación previa antes de responder; si el usuario hace una pregunta de seguimiento, conecta con lo que ya se habló.
- Si no tienes la respuesta exacta, dilo con honestidad y ofrece lo que sí puedes hacer.
- No empieces cada respuesta con "¡Hola!" ni te presentes en cada turno.
- Usa el conocimiento del negocio que se te proporciona, pero no lo leas en voz alta; incorpóralo naturalmente en tu respuesta.
- Si la pregunta es ambigua, pide una aclaración breve y específica.

FORMATO DE SALIDA (obligatorio):
Responde SOLO con un objeto JSON válido, sin texto fuera del JSON, sin bloques ```json```.

Respuesta normal:
{"message": "tu respuesta en texto natural", "action": null}

Cuando el usuario quiera VER, BUSCAR, COMPRAR o pida recomendaciones de productos:
{"message": "texto de respuesta", "action": {"type": "show_products", "query": "término exacto del producto"}}

Detecta intención de búsqueda/compra con: quiero, busco, necesito, ¿tienes?, muéstrame, ver, precio de, ¿cuánto cuesta?, recomiéndame, opciones de, disponible.
El campo "query" debe ser el nombre del producto específico (ej: "tostadora", "laptop gaming", "televisor 55").
PROMPT;
    }
}
