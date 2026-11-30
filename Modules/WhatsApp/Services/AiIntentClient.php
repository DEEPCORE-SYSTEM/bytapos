<?php

namespace Modules\WhatsApp\Services;

use App\Services\Licensing\LicenseManager;
use App\Utils\ModuleUtil;
use Illuminate\Support\Facades\Http;

/**
 * Usa la configuración del módulo Ai existente (proveedor, modelo y clave
 * cifrada por negocio) SOLO para interpretar lenguaje: extraer términos de
 * búsqueda y referencias a opciones mostradas. No recibe precios ni datos del
 * cliente más allá del texto del mensaje, y su salida se valida antes de usarse.
 * Si el módulo Ai no está disponible o falla, devuelve null (se usan reglas).
 */
class AiIntentClient
{
    public function __construct(private readonly ModuleUtil $moduleUtil, private readonly LicenseManager $licenses) {}

    public function available(int $businessId): bool
    {
        return class_exists(\Modules\Ai\Utils\AiUtil::class)
            && $this->moduleUtil->isModuleInstalled('Ai')
            && $this->licenses->hasModule('ai')
            && $this->moduleUtil->hasBusinessSubscriptionPermission($businessId, 'ai_module');
    }

    public function interpret(int $businessId, string $text, array $previousLabels): ?array
    {
        try {
            if (! $this->available($businessId)) {
                return null;
            }

            $settings = app(\Modules\Ai\Utils\AiUtil::class)->getSettings($businessId);
            $apiKey = trim((string) ($settings['openai_api_key'] ?? config('services.openai.api_key', '')));
            if (empty($settings['support_enabled']) || $apiKey === '') {
                return null;
            }

            $model = trim((string) ($settings['support_model'] ?? '')) ?: 'gpt-4.1-mini';
            $baseUrl = rtrim((string) config('services.openai.base_url', 'https://api.openai.com/v1'), '/');

            $response = Http::timeout(20)->withToken($apiKey)->acceptJson()->post($baseUrl.'/responses', [
                'model' => $model,
                'input' => $this->prompt($text, $previousLabels),
            ]);
            if (! $response->successful()) {
                return null;
            }

            $raw = trim((string) ($response->json('output_text') ?? data_get($response->json(), 'output.0.content.0.text', '')));
            if (preg_match('/\{.*\}/s', $raw, $m) !== 1) {
                return null;
            }
            $data = json_decode($m[0], true, 4);

            return is_array($data) ? $data : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function prompt(string $text, array $previousLabels): string
    {
        $options = '';
        foreach (array_values($previousLabels) as $i => $label) {
            $options .= ($i + 1).'. '.$label."\n";
        }

        return "Eres un clasificador para la atención por WhatsApp de una tienda. No respondas al cliente ni inventes datos.\n"
            ."Devuelve SOLO un objeto JSON: {\"intent\": \"greeting|thanks|handoff|select|search|unclear\", \"terms\": [palabras clave del producto], \"options\": [números de opciones anteriores]}.\n"
            ."- handoff: pide hablar con una persona o asesor.\n"
            ."- select: se refiere a opciones mostradas antes (por número, orden o atributo).\n"
            ."- search: pregunta precio o disponibilidad de un producto; terms = nombre, marca, modelo, medida o código, sin palabras como precio o cuánto.\n"
            .($options !== '' ? "Opciones mostradas antes:\n".$options : "No hay opciones anteriores.\n")
            ."Mensaje del cliente:\n".mb_substr($text, 0, 500);
    }
}
