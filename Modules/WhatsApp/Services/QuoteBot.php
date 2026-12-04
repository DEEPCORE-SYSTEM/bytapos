<?php

namespace Modules\WhatsApp\Services;

use App\Services\Licensing\LicenseManager;
use App\Utils\ModuleUtil;
use Illuminate\Support\Facades\DB;
use Modules\WhatsApp\Entities\WhatsAppConnection;
use Modules\WhatsApp\Entities\WhatsAppConversation;
use Modules\WhatsApp\Entities\WhatsAppMessage;
use Modules\WhatsApp\Exceptions\RetryableSendException;

/**
 * Procesa un mensaje entrante en cola y responde con precios del POS.
 * Respeta la toma manual: se comprueba al reclamar el mensaje y otra vez,
 * con bloqueo de fila, justo antes de enviar.
 */
class QuoteBot
{
    public function __construct(
        private readonly MessageInterpreter $interpreter,
        private readonly PriceQuoteService $quotes,
        private readonly ReplyComposer $composer,
        private readonly GraphApiClient $graph,
        private readonly ModuleUtil $moduleUtil,
        private readonly LicenseManager $licenses,
        private readonly AiAgentReply $aiAgent,
    ) {}

    public function handle(int $messageId): void
    {
        $locale = app()->getLocale();
        app()->setLocale((string) config('whatsapp.bot_locale', 'es'));

        try {
            $this->process($messageId);
        } finally {
            app()->setLocale($locale);
        }
    }

    private function process(int $messageId): void
    {
        // Reclamo atómico: un reintento o un trabajo duplicado no responde dos veces.
        $claimed = WhatsAppMessage::where('id', $messageId)
            ->where('direction', WhatsAppMessage::IN)
            ->where('status', 'queued')
            ->update(['status' => 'processing', 'attempts' => DB::raw('attempts + 1'), 'updated_at' => now()]);
        if ($claimed === 0) {
            return;
        }

        $message = WhatsAppMessage::findOrFail($messageId);
        $conversation = WhatsAppConversation::findOrFail($message->conversation_id);
        $connection = WhatsAppConnection::findOrFail($message->connection_id);

        if ((int) $conversation->business_id !== (int) $connection->business_id
            || (int) $message->business_id !== (int) $connection->business_id
            || (int) $conversation->connection_id !== (int) $connection->id) {
            $this->finish($message, 'ignored');

            return;
        }

        if (! $this->botAllowed($connection, $conversation)) {
            $this->finish($message, 'skipped_manual');
            $conversation->forceFill(['needs_attention' => true])->save();

            return;
        }

        // Modo "asistente IA": ARIA redacta la respuesta con los precios del POS.
        // Si la IA no responde, se continúa con el cotizador clásico.
        if ($connection->isAiAgent()) {
            $ai = $this->aiAgent->reply($connection, $conversation, $message);
            if ($ai !== null) {
                $aiContext = ['options' => [], 'misses' => 0];
                $this->send($connection, $conversation, $message, $ai['reply'], $aiContext, $ai['handoff'], $ai['attention'] ?? $ai['handoff']);

                return;
            }
        }

        $context = (array) ($conversation->bot_context ?? []);
        $previous = array_values((array) ($context['options'] ?? []));
        $intent = $this->interpreter->interpret($connection, (string) $message->body, array_column($previous, 'label'));

        [$reply, $context, $handoff, $attention] = $this->decide($connection, $intent, $context, $previous);

        $this->send($connection, $conversation, $message, $reply, $context, $handoff, $attention);
    }

    /** @return array{0: string, 1: array, 2: bool, 3: bool} */
    private function decide(WhatsAppConnection $connection, array $intent, array $context, array $previous): array
    {
        $misses = (int) ($context['misses'] ?? 0);
        $currency = $this->quotes->currency((int) $connection->business_id);
        $locationName = (string) DB::table('business_locations')
            ->where('business_id', $connection->business_id)->where('id', $connection->location_id)->value('name');

        switch ($intent['intent']) {
            case 'greeting':
                return [__('whatsapp::lang.bot_greeting'), $context, false, false];

            case 'thanks':
                return [__('whatsapp::lang.bot_thanks'), $context, false, false];

            case 'handoff':
                return [__('whatsapp::lang.bot_handoff'), ['options' => [], 'misses' => 0], true, true];

            case 'select':
                $ids = [];
                foreach ($intent['options'] as $index) {
                    if (isset($previous[$index]['variation_id'])) {
                        $ids[] = (int) $previous[$index]['variation_id'];
                    }
                }
                $options = $this->quotes->quoteVariations($connection, $ids);
                if (empty($options)) {
                    return [__('whatsapp::lang.bot_option_unavailable'), $context, false, true];
                }

                return [$this->composer->quote($options, $currency, $locationName), $context, false, $this->missingPrices($options)];

            case 'search':
                $result = $this->quotes->search($connection, $intent['terms']);
                if (in_array($result['status'], ['ok', 'partial'], true)) {
                    $context = [
                        'options' => array_map(fn ($o) => ['variation_id' => $o['variation_id'], 'label' => $o['label']], $result['options']),
                        'misses' => 0,
                    ];
                    $text = $this->composer->quote($result['options'], $currency, $locationName, $result['status'] === 'partial', $intent['terms']);

                    return [$text, $context, false, $this->missingPrices($result['options'])];
                }
                if ($result['status'] === 'too_many') {
                    return [__('whatsapp::lang.bot_too_many'), $context, false, false];
                }
                break;
        }

        // Sin coincidencia clara: se pide aclaración y, si persiste, pasa al vendedor.
        $misses++;
        if ($misses >= (int) config('whatsapp.quote.handoff_after_misses', 2)) {
            return [__('whatsapp::lang.bot_handoff_unclear'), ['options' => [], 'misses' => 0], true, true];
        }
        $context['misses'] = $misses;

        return [__('whatsapp::lang.bot_clarify'), $context, false, false];
    }

    private function send(
        WhatsAppConnection $connection,
        WhatsAppConversation $conversation,
        WhatsAppMessage $inbound,
        string $reply,
        array $context,
        bool $handoff,
        bool $attention,
    ): void {
        // Última comprobación con bloqueo: si un vendedor tomó el chat mientras
        // se preparaba la respuesta, el bot no envía nada.
        $outbound = DB::transaction(function () use ($connection, $conversation, $inbound, $reply) {
            $fresh = WhatsAppConversation::whereKey($conversation->id)->lockForUpdate()->first();
            $freshConnection = WhatsAppConnection::whereKey($connection->id)->first();
            if (! $fresh || ! $freshConnection || ! $this->botAllowed($freshConnection, $fresh)
                || WhatsAppMessage::whereKey($inbound->id)->value('status') !== 'processing') {
                return null;
            }

            return WhatsAppMessage::create([
                'business_id' => $connection->business_id,
                'connection_id' => $connection->id,
                'conversation_id' => $conversation->id,
                'direction' => WhatsAppMessage::OUT,
                'sender' => 'bot',
                'type' => 'text',
                'body' => $reply,
                'status' => 'pending',
                'reply_to_provider_id' => $inbound->provider_message_id,
            ]);
        });

        if ($outbound === null) {
            if (WhatsAppMessage::whereKey($inbound->id)->value('status') === 'processing') {
                $this->finish($inbound, 'skipped_manual');
            }
            WhatsAppConversation::whereKey($conversation->id)->update(['needs_attention' => true]);

            return;
        }

        $result = $this->graph->sendText($connection, $conversation->wa_id, $reply, $inbound->provider_message_id);

        if (! $result['ok'] && $result['retryable']) {
            // Nunca se envió: se descarta el borrador y el mensaje vuelve a la cola.
            $outbound->delete();
            WhatsAppMessage::whereKey($inbound->id)->where('status', 'processing')->update(['status' => 'queued']);

            throw new RetryableSendException((string) $result['error_code']);
        }

        $outbound->forceFill($result['ok']
            ? ['status' => 'sent', 'provider_message_id' => $result['id']]
            : ['status' => 'failed', 'error_code' => $result['error_code'], 'error_message' => $result['error_message']]
        )->save();

        $this->finish($inbound, $result['ok'] ? 'processed' : 'failed');

        $updates = ['bot_context' => json_encode($context), 'last_message_at' => now()];
        if ($handoff) {
            $updates['mode'] = WhatsAppConversation::MODE_MANUAL;
            $updates['assigned_user_id'] = null;
        }
        if ($attention || $handoff || ! $result['ok']) {
            $updates['needs_attention'] = true;
        }
        WhatsAppConversation::whereKey($conversation->id)->update($updates);
    }

    public function botAllowed(WhatsAppConnection $connection, WhatsAppConversation $conversation): bool
    {
        return $connection->isReadyForTraffic()
            && $connection->isAutomatic()
            && ! $conversation->isManual()
            && $this->licenses->hasModule('whatsapp')
            && $this->moduleUtil->hasBusinessSubscriptionPermission((int) $connection->business_id, 'whatsapp_module');
    }

    private function missingPrices(array $options): bool
    {
        foreach ($options as $option) {
            if (empty($option['prices'])) {
                return true;
            }
        }

        return false;
    }

    private function finish(WhatsAppMessage $message, string $status): void
    {
        WhatsAppMessage::whereKey($message->id)->update(['status' => $status, 'updated_at' => now()]);
    }
}
