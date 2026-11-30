<?php

namespace Modules\WhatsApp\Http\Controllers;

use App\Utils\ModuleUtil;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\WhatsApp\Entities\WhatsAppConnection;
use Illuminate\Support\Facades\Log;
use Modules\WhatsApp\Jobs\ProcessInboundMessage;
use Modules\WhatsApp\Services\QuoteBot;
use Modules\WhatsApp\Services\WebhookIngestor;

/**
 * Webhook de WhatsApp Cloud API. Cada conexión tiene su propia URL
 * (/api/whatsapp/webhook/{webhookKey}), su token de verificación y su
 * secreto de app; así un negocio nunca recibe eventos de otro.
 */
class WebhookController extends Controller
{
    public function verify(Request $request, string $webhookKey)
    {
        $connection = WhatsAppConnection::where('webhook_key', $webhookKey)->first();
        $expected = $connection?->secret('verify_token');

        // PHP convierte "hub.mode" en "hub_mode" al leer la query string.
        $mode = $request->query('hub_mode');
        $provided = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');

        abort_unless(
            $expected !== null && $mode === 'subscribe' && is_string($provided) && hash_equals($expected, $provided)
                && is_string($challenge) && preg_match('/^[A-Za-z0-9_\-]{1,128}$/', $challenge),
            403
        );

        return response($challenge, 200)->header('Content-Type', 'text/plain');
    }

    public function receive(Request $request, string $webhookKey, WebhookIngestor $ingestor, ModuleUtil $moduleUtil)
    {
        $connection = WhatsAppConnection::where('webhook_key', $webhookKey)->first();
        $secret = $connection?->secret('app_secret');
        $signature = (string) $request->header('X-Hub-Signature-256', '');

        // Firma HMAC-SHA256 sobre el cuerpo ORIGINAL (bytes exactos recibidos).
        $raw = $request->getContent();
        abort_unless(
            $secret !== null && str_starts_with($signature, 'sha256=')
                && hash_equals('sha256='.hash_hmac('sha256', $raw, $secret), $signature),
            403
        );

        // Autenticado pero sin derecho a operar: se acusa recibo para que Meta
        // no reintente, sin procesar nada.
        if (! $connection->is_active || ! $moduleUtil->hasBusinessSubscriptionPermission((int) $connection->business_id, 'whatsapp_module')) {
            return response('EVENT_RECEIVED', 200);
        }

        $payload = json_decode($raw, true, 32);
        if (! is_array($payload)) {
            return response('EVENT_RECEIVED', 200);
        }

        foreach ($ingestor->ingest($connection, $payload) as $messageId) {
            if (config('whatsapp.process_inline', true)) {
                $this->processNow($messageId);
            } else {
                ProcessInboundMessage::queue($messageId);
            }
        }

        return response('EVENT_RECEIVED', 200);
    }

    /**
     * Responde en la misma petición, sin cola ni cron (hosting compartido).
     * Si Meta reintenta por demora, el ingestor descarta el duplicado y
     * QuoteBot reclama cada mensaje de forma atómica: nunca responde dos veces.
     */
    private function processNow(int $messageId): void
    {
        @set_time_limit(60);

        try {
            app(QuoteBot::class)->handle($messageId);
        } catch (\Throwable $e) {
            Log::error('WhatsApp: fallo al responder en línea', [
                'message_id' => $messageId,
                'exception' => $e::class,
                'error' => mb_substr($e->getMessage(), 0, 300),
            ]);
        }
    }
}
