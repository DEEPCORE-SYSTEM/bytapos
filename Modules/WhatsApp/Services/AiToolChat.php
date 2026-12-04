<?php

namespace Modules\WhatsApp\Services;

use Illuminate\Support\Facades\Http;

/**
 * Conversación con OpenAI (API /responses) en la que la IA puede llamar
 * herramientas. Cada herramienta la ejecuta NUESTRO código (callback): la IA
 * nunca toca la base de datos. Usa la clave y el modelo del módulo IA.
 */
class AiToolChat
{
    private const MAX_ROUNDS = 4;

    private const TIMEOUT = 25;

    /**
     * @param  list<array{role: string, content: string}>  $messages
     * @param  list<array>  $tools  definiciones de funciones (formato /responses)
     * @param  callable(string $name, array $args): mixed  $runTool
     * @return array{ok: bool, text: string, error: ?string}
     */
    public function run(array $settings, string $instructions, array $messages, array $tools, callable $runTool): array
    {
        $apiKey = trim((string) ($settings['openai_api_key'] ?? config('services.openai.api_key', '')));
        if ($apiKey === '') {
            return ['ok' => false, 'text' => '', 'error' => 'missing_openai_api_key'];
        }

        $model = trim((string) ($settings['support_model'] ?? '')) ?: 'gpt-4.1-mini';
        $baseUrl = rtrim((string) config('services.openai.base_url', 'https://api.openai.com/v1'), '/');

        $input = array_map(fn ($m) => ['role' => $m['role'], 'content' => $m['content']], $messages);

        for ($round = 0; $round < self::MAX_ROUNDS; $round++) {
            $payload = ['model' => $model, 'instructions' => $instructions, 'input' => $input];
            // En la última vuelta ya no se ofrecen herramientas: debe responder.
            if (! empty($tools) && $round < self::MAX_ROUNDS - 1) {
                $payload['tools'] = $tools;
            }

            $response = Http::timeout(self::TIMEOUT)->withToken($apiKey)->acceptJson()
                ->post($baseUrl.'/responses', $payload);

            if (! $response->successful()) {
                return ['ok' => false, 'text' => '', 'error' => 'http_'.$response->status().': '.mb_substr((string) data_get($response->json(), 'error.message', ''), 0, 200)];
            }

            $output = (array) $response->json('output', []);
            $calls = array_values(array_filter($output, fn ($item) => ($item['type'] ?? null) === 'function_call'));

            if (empty($calls)) {
                return ['ok' => true, 'text' => $this->text($output), 'error' => null];
            }

            // Se devuelven a la IA sus propios pasos y el resultado de cada herramienta.
            foreach ($output as $item) {
                $input[] = $item;
            }
            foreach ($calls as $call) {
                $args = json_decode((string) ($call['arguments'] ?? '{}'), true);
                $result = $runTool((string) ($call['name'] ?? ''), is_array($args) ? $args : []);
                $input[] = [
                    'type' => 'function_call_output',
                    'call_id' => (string) ($call['call_id'] ?? ''),
                    'output' => is_string($result) ? $result : json_encode($result, JSON_UNESCAPED_UNICODE),
                ];
            }
        }

        return ['ok' => false, 'text' => '', 'error' => 'too_many_tool_rounds'];
    }

    private function text(array $output): string
    {
        $parts = [];
        foreach ($output as $item) {
            if (($item['type'] ?? null) !== 'message') {
                continue;
            }
            foreach ((array) ($item['content'] ?? []) as $content) {
                if (($content['type'] ?? null) === 'output_text') {
                    $parts[] = (string) ($content['text'] ?? '');
                }
            }
        }

        return trim(implode("\n", $parts));
    }
}
