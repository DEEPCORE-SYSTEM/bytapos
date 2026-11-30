<?php

namespace Modules\WhatsApp\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Modules\WhatsApp\Entities\WhatsAppConnection;
use Modules\WhatsApp\Entities\WhatsAppConversation;
use Modules\WhatsApp\Entities\WhatsAppMessage;

/**
 * Persiste lo que llega del webhook (ya autenticado por firma):
 * mensajes entrantes (deduplicados por wamid) y estados de los salientes.
 * Devuelve los ids internos de los mensajes que deben procesarse en cola.
 */
class WebhookIngestor
{
    private const STATUS_RANK = ['pending' => 0, 'sent' => 1, 'delivered' => 2, 'read' => 3];

    /** @return list<int> */
    public function ingest(WhatsAppConnection $connection, array $payload): array
    {
        if (($payload['object'] ?? null) !== 'whatsapp_business_account') {
            return [];
        }

        $queued = [];

        foreach ((array) ($payload['entry'] ?? []) as $entry) {
            // Si se configuró la WABA, solo se aceptan eventos de esa cuenta.
            if (! empty($connection->waba_id) && (string) ($entry['id'] ?? '') !== (string) $connection->waba_id) {
                continue;
            }

            foreach ((array) ($entry['changes'] ?? []) as $change) {
                if (($change['field'] ?? null) !== 'messages' || ! is_array($change['value'] ?? null)) {
                    continue;
                }
                $value = $change['value'];

                // Evita cruces: el evento debe ser del número de ESTA conexión.
                if ((string) data_get($value, 'metadata.phone_number_id') !== (string) $connection->phone_number_id) {
                    continue;
                }

                $names = [];
                foreach ((array) ($value['contacts'] ?? []) as $contact) {
                    if (isset($contact['wa_id']) && is_string($contact['wa_id'])) {
                        $names[$contact['wa_id']] = mb_substr((string) data_get($contact, 'profile.name', ''), 0, 191) ?: null;
                    }
                }

                foreach ((array) ($value['messages'] ?? []) as $message) {
                    $id = $this->storeInbound($connection, (array) $message, $names);
                    if ($id !== null) {
                        $queued[] = $id;
                    }
                }

                foreach ((array) ($value['statuses'] ?? []) as $status) {
                    $this->applyStatus($connection, (array) $status);
                }
            }
        }

        $connection->forceFill(['last_webhook_at' => now()])->saveQuietly();

        return $queued;
    }

    /** @return int|null id interno si quedó en cola para el bot */
    private function storeInbound(WhatsAppConnection $connection, array $message, array $names): ?int
    {
        $providerId = $message['id'] ?? null;
        $from = $message['from'] ?? null;
        $type = $message['type'] ?? 'unknown';
        if (! is_string($providerId) || $providerId === '' || strlen($providerId) > 191
            || ! is_string($from) || ! preg_match('/^[0-9]{6,20}$/', $from) || ! is_string($type)) {
            return null;
        }

        $body = match ($type) {
            'text' => (string) data_get($message, 'text.body', ''),
            'interactive' => (string) (data_get($message, 'interactive.button_reply.title') ?? data_get($message, 'interactive.list_reply.title') ?? ''),
            'button' => (string) data_get($message, 'button.text', ''),
            default => null,
        };
        $isText = $body !== null && trim($body) !== '';

        $conversation = $this->conversationFor($connection, $from, $names[$from] ?? null);
        $toBot = $isText && $connection->isAutomatic() && ! $conversation->isManual();

        $status = match (true) {
            ! $isText => 'ignored',
            $toBot => 'queued',
            default => 'skipped_manual',
        };

        $now = now();
        $inserted = DB::table('whatsapp_messages')->insertOrIgnore([
            'business_id' => $connection->business_id,
            'connection_id' => $connection->id,
            'conversation_id' => $conversation->id,
            'direction' => WhatsAppMessage::IN,
            'sender' => 'customer',
            'provider_message_id' => $providerId,
            'type' => mb_substr($type, 0, 32),
            'body' => $isText ? mb_substr($body, 0, 4096) : null,
            'status' => $status,
            'provider_timestamp' => is_numeric($message['timestamp'] ?? null) ? (int) $message['timestamp'] : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if ($inserted === 0) {
            return null; // reintento de Meta ya registrado
        }

        $conversation->forceFill([
            'last_inbound_at' => $now,
            'last_message_at' => $now,
            'unread_count' => $conversation->unread_count + 1,
            'needs_attention' => $conversation->needs_attention || $status !== 'queued',
        ])->save();

        if ($status !== 'queued') {
            return null;
        }

        return (int) WhatsAppMessage::where('connection_id', $connection->id)
            ->where('provider_message_id', $providerId)
            ->value('id');
    }

    private function conversationFor(WhatsAppConnection $connection, string $waId, ?string $name): WhatsAppConversation
    {
        $attributes = ['connection_id' => $connection->id, 'wa_id' => $waId];
        $values = [
            'business_id' => $connection->business_id,
            'location_id' => $connection->location_id,
            'mode' => WhatsAppConversation::MODE_BOT,
        ];

        try {
            $conversation = WhatsAppConversation::firstOrCreate($attributes, $values);
        } catch (QueryException $e) {
            // Carrera con otra entrega simultánea: ya existe.
            $conversation = WhatsAppConversation::where($attributes)->firstOrFail();
        }

        if ($name !== null && $conversation->contact_name !== $name) {
            $conversation->contact_name = $name;
        }

        return $conversation;
    }

    private function applyStatus(WhatsAppConnection $connection, array $status): void
    {
        $providerId = $status['id'] ?? null;
        $state = $status['status'] ?? null;
        if (! is_string($providerId) || strlen($providerId) > 191 || ! in_array($state, ['sent', 'delivered', 'read', 'failed'], true)) {
            return;
        }

        $message = WhatsAppMessage::where('connection_id', $connection->id)
            ->where('direction', WhatsAppMessage::OUT)
            ->where('provider_message_id', $providerId)
            ->first();
        if (! $message) {
            return;
        }

        if ($state === 'failed') {
            if ($message->status !== 'read') {
                $message->forceFill([
                    'status' => 'failed',
                    'error_code' => mb_substr((string) data_get($status, 'errors.0.code', 'failed'), 0, 64),
                    'error_message' => mb_substr((string) data_get($status, 'errors.0.title', ''), 0, 255) ?: null,
                ])->save();
            }

            return;
        }

        $current = self::STATUS_RANK[$message->status] ?? -1;
        if (self::STATUS_RANK[$state] > $current) {
            $message->forceFill(['status' => $state])->save();
        }
    }
}
