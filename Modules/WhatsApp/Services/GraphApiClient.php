<?php

namespace Modules\WhatsApp\Services;

use Illuminate\Support\Facades\Http;
use Modules\WhatsApp\Entities\WhatsAppConnection;

/**
 * Envío de mensajes por la Graph API oficial (WhatsApp Cloud API).
 * Nunca registra ni devuelve el token.
 */
class GraphApiClient
{
    /**
     * @return array{ok: bool, id: ?string, retryable: bool, error_code: ?string, error_message: ?string}
     */
    public function sendText(WhatsAppConnection $connection, string $to, string $body, ?string $replyToProviderId = null): array
    {
        $token = $connection->secret('access_token');
        if ($token === null || empty($connection->phone_number_id)) {
            return $this->failure('not_configured', 'Falta el token o el identificador del número.', false);
        }

        if (! preg_match('/^[1-9][0-9]{6,15}$/', $to)) {
            return $this->failure('invalid_recipient', 'Destinatario inválido.', false);
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'text',
            'text' => ['preview_url' => false, 'body' => mb_substr($body, 0, 4096)],
        ];
        if ($replyToProviderId) {
            $payload['context'] = ['message_id' => $replyToProviderId];
        }

        try {
            $response = Http::timeout((int) config('whatsapp.http_timeout', 15))
                ->withToken($token)
                ->acceptJson()
                ->post($this->messagesUrl($connection), $payload);
        } catch (\Throwable $e) {
            return $this->failure('http_exception', 'No se pudo conectar con Meta.', true);
        }

        $id = $response->json('messages.0.id');
        if ($response->successful() && is_string($id) && $id !== '') {
            return ['ok' => true, 'id' => $id, 'retryable' => false, 'error_code' => null, 'error_message' => null];
        }

        $status = $response->status();
        $code = (string) ($response->json('error.code') ?? $status);
        $message = mb_substr((string) ($response->json('error.message') ?? 'Respuesta inválida de Meta.'), 0, 250);

        return $this->failure($code, $message, $status === 429 || $status >= 500);
    }

    public function messagesUrl(WhatsAppConnection $connection): string
    {
        $base = rtrim((string) config('whatsapp.graph_base_url', 'https://graph.facebook.com'), '/');
        $version = preg_match('/^v[0-9]{1,3}\.[0-9]{1,2}$/', (string) $connection->api_version)
            ? $connection->api_version
            : config('whatsapp.default_api_version', 'v24.0');

        return $base.'/'.$version.'/'.rawurlencode((string) $connection->phone_number_id).'/messages';
    }

    private function failure(string $code, string $message, bool $retryable): array
    {
        return ['ok' => false, 'id' => null, 'retryable' => $retryable, 'error_code' => $code, 'error_message' => $message];
    }
}
