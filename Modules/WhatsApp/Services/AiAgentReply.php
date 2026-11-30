<?php

namespace Modules\WhatsApp\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\WhatsApp\Entities\WhatsAppConnection;
use Modules\WhatsApp\Entities\WhatsAppConversation;
use Modules\WhatsApp\Entities\WhatsAppMessage;

/**
 * Modo "asistente IA": ARIA (Modules/Ai) conversa con el cliente usando
 * SOLO los productos y precios que entrega PriceQuoteService (misma sucursal
 * y listas de precios autorizadas que el cotizador). La IA redacta; las
 * cifras salen del POS.
 *
 * Devuelve null si la IA no está disponible o falla: QuoteBot usa entonces
 * el cotizador clásico como respaldo.
 */
class AiAgentReply
{
    private const HISTORY_MESSAGES = 10;

    private const CATALOGUE_LIMIT = 40;

    public function __construct(
        private readonly PriceQuoteService $quotes,
        private readonly ReplyComposer $composer,
        private readonly MessageInterpreter $interpreter,
        private readonly StockAvailability $stock,
    ) {}

    /** @return array{reply: string, handoff: bool}|null */
    public function reply(WhatsAppConnection $connection, WhatsAppConversation $conversation, WhatsAppMessage $inbound): ?array
    {
        if (! class_exists(\Modules\Ai\Utils\AiProviderClient::class) || ! class_exists(\Modules\Ai\Utils\AiUtil::class)) {
            return null;
        }

        $text = trim((string) $inbound->body);
        if ($text === '') {
            return null;
        }

        // Pedido explícito de un humano: se respeta sin gastar IA.
        if ($this->interpreter->rules($text)['intent'] === 'handoff') {
            return ['reply' => __('whatsapp::lang.bot_handoff'), 'handoff' => true];
        }

        try {
            $businessId = (int) $connection->business_id;
            $settings = app(\Modules\Ai\Utils\AiUtil::class)->getSettings($businessId);
            $settings['support_provider'] = 'openai';

            $currency = $this->quotes->currency($businessId);
            $locationName = (string) DB::table('business_locations')
                ->where('business_id', $businessId)->where('id', $connection->location_id)->value('name');

            $options = $this->applyStockPermissions($connection, $this->relevantProducts($connection, $text));
            $context = $this->buildContext($connection, $conversation, $options, $currency, $locationName, $businessId, $text);
            $history = $this->history($conversation, (int) $inbound->id);

            $result = app(\Modules\Ai\Utils\AiProviderClient::class)
                ->answerSupport($settings, Str::limit($text, 2000, ''), $context, $history, 'chatbot');

            if (($result['status'] ?? '') !== 'ok') {
                Log::warning('WhatsApp IA: proveedor sin respuesta', [
                    'connection_id' => $connection->id,
                    'status' => $result['status'] ?? null,
                    'reason' => data_get($result, 'details.reason'),
                ]);

                return null;
            }

            ['message' => $message, 'action' => $action] = $this->parse((string) ($result['answer'] ?? ''));
            if ($message === '') {
                return null;
            }

            $type = (string) ($action['type'] ?? '');
            if ($type === 'handoff') {
                return ['reply' => $this->clean($message), 'handoff' => true];
            }

            // La IA pidió mostrar productos y no escribió precios: se agrega la
            // cotización exacta del POS para que las cifras nunca sean inventadas.
            if ($type === 'show_products' && ! $this->mentionsPrice($message, $currency)) {
                $query = trim((string) ($action['query'] ?? ''));
                $found = $query !== '' ? $this->quotes->search($connection, $this->interpreter->rules($query)['terms'] ?: [$query]) : null;
                $shown = $found && in_array($found['status'], ['ok', 'partial'], true)
                    ? $this->applyStockPermissions($connection, $found['options'])
                    : [];
                if (! empty($shown)) {
                    $message .= "\n\n".$this->composer->quote($shown, $currency, $locationName);
                }
            }

            return ['reply' => $this->clean($message), 'handoff' => false];
        } catch (\Throwable $e) {
            Log::error('WhatsApp IA: error', ['connection_id' => $connection->id, 'message' => $e->getMessage()]);

            return null;
        }
    }

    /** Productos que coinciden con el mensaje + un resumen del catálogo de la sucursal. */
    private function relevantProducts(WhatsAppConnection $connection, string $text): array
    {
        $options = [];

        $terms = $this->interpreter->rules($text)['terms'] ?? [];
        if (! empty($terms)) {
            $found = $this->quotes->search($connection, $terms, 10);
            if (in_array($found['status'], ['ok', 'partial'], true)) {
                $options = $found['options'];
            }
        }

        $known = array_column($options, 'variation_id');
        $catalogueIds = array_values(array_diff($this->catalogueVariationIds($connection), $known));
        $room = max(0, self::CATALOGUE_LIMIT - count($options));
        if ($room > 0 && ! empty($catalogueIds)) {
            $options = array_merge($options, $this->quotes->quoteVariations($connection, array_slice($catalogueIds, 0, $room)));
        }

        return $options;
    }

    /**
     * Agrega el stock a cada opción según el permiso "stock" y, si está activo
     * "hide_out_of_stock", quita los agotados. Sin permiso no se lee el stock.
     */
    private function applyStockPermissions(WhatsAppConnection $connection, array $options): array
    {
        if ($connection->aiStockLevel() === WhatsAppConnection::STOCK_NONE || empty($options)) {
            return $options;
        }

        $stock = $this->stock->forVariations($connection, array_column($options, 'variation_id'));
        $hide = (bool) $connection->aiPermission('hide_out_of_stock');

        $result = [];
        foreach ($options as $option) {
            $info = $stock[(int) $option['variation_id']] ?? null;
            if ($hide && $info !== null && ! $info['available']) {
                continue;
            }
            $option['stock'] = $info;
            $result[] = $option;
        }

        return $result;
    }

    /** Variantes a la venta en la sucursal (mismos filtros que el cotizador). */
    private function catalogueVariationIds(WhatsAppConnection $connection): array
    {
        $query = DB::table('variations as v')
            ->join('products as p', 'p.id', '=', 'v.product_id')
            ->join('product_locations as pl', function ($join) use ($connection) {
                $join->on('pl.product_id', '=', 'p.id')->where('pl.location_id', '=', (int) $connection->location_id);
            })
            ->where('p.business_id', (int) $connection->business_id)
            ->where('p.is_inactive', 0)
            ->where('p.not_for_selling', 0)
            ->whereIn('p.type', ['single', 'variable', 'combo'])
            ->whereNull('v.deleted_at');

        if (Schema::hasColumn('products', 'deleted_at')) {
            $query->whereNull('p.deleted_at');
        }

        return $query->orderBy('p.name')->orderBy('v.id')
            ->limit(self::CATALOGUE_LIMIT)
            ->pluck('v.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function buildContext(
        WhatsAppConnection $connection,
        WhatsAppConversation $conversation,
        array $options,
        array $currency,
        string $locationName,
        int $businessId,
        string $question
    ): string {
        $businessName = (string) DB::table('business')->where('id', $businessId)->value('name');

        $parts = [];
        $parts[] = implode("\n", [
            'CANAL: WhatsApp del negocio "'.$businessName.'", sucursal "'.$locationName.'".',
            'REGLAS DEL CANAL:',
            '- Usa SOLO los productos y precios de la lista "PRODUCTOS Y PRECIOS". Nunca inventes productos, precios, descuentos ni stock.',
            '- Si el producto no está en la lista, dilo con honestidad y ofrece alternativas de la lista o hablar con un asesor.',
            '- Los precios incluyen impuestos. Escribe los montos tal como aparecen en la lista.',
            '- Respuestas breves (máximo 6 líneas), cálidas y naturales. Para resaltar usa *texto* (un solo asterisco).',
            '- No repitas saludos si la conversación ya empezó.',
            '- Si el cliente pide hablar con una persona, un asesor o un vendedor, o tiene un reclamo, responde con action {"type": "handoff"}.',
            '- Si ya escribiste los precios en tu mensaje, usa "action": null.',
        ]);

        $stockLevel = $connection->aiStockLevel();
        $parts[] = match ($stockLevel) {
            WhatsAppConnection::STOCK_EXACT => "STOCK: cada producto indica su stock en esta sucursal. Puedes decir la cantidad disponible. Si está agotado, dilo y ofrece alternativas disponibles. No prometas más unidades de las que hay.",
            WhatsAppConnection::STOCK_AVAILABILITY => "STOCK: cada producto indica si está \"disponible\" o \"agotado\". Informa solo eso, NUNCA digas cantidades. Si está agotado, dilo y ofrece alternativas disponibles.",
            default => "STOCK: no tienes acceso al stock. Si preguntan por disponibilidad, di que un asesor lo confirmará; no afirmes que hay o no hay unidades.",
        };
        if ($stockLevel !== WhatsAppConnection::STOCK_NONE && $connection->aiPermission('hide_out_of_stock')) {
            $parts[] = 'La lista solo incluye productos con stock: no ofrezcas productos que no aparezcan en ella.';
        }

        if (! empty($conversation->contact_name)) {
            $parts[] = 'El cliente se llama "'.Str::limit(strip_tags((string) $conversation->contact_name), 60, '').'". Puedes llamarlo por su primer nombre.';
        }

        $lines = ['PRODUCTOS Y PRECIOS (sucursal '.$locationName.'):'];
        foreach ($options as $option) {
            if (empty($option['prices'])) {
                $lines[] = '- '.$option['label'].': precio a confirmar con un asesor'.$this->stockLabel($option, $stockLevel);

                continue;
            }
            $prices = [];
            foreach ($option['prices'] as $price) {
                $entry = $price['label'].' '.$this->composer->money((float) $price['amount'], $currency);
                if (! empty($price['conditions'])) {
                    $entry .= ' ('.$price['conditions'].')';
                }
                if (! empty($price['discount']['final'])) {
                    $entry .= ', con descuento '.$this->composer->money((float) $price['discount']['final'], $currency);
                }
                $prices[] = $entry;
            }
            $lines[] = '- '.$option['label'].($option['sku'] ? ' [cód. '.$option['sku'].']' : '').': '.implode('; ', $prices)
                .$this->stockLabel($option, $stockLevel);
        }
        if (count($lines) === 1) {
            $lines[] = '(no hay productos disponibles para cotizar en esta sucursal)';
        }
        $parts[] = implode("\n", $lines);

        $documents = $this->knowledgeDocuments($businessId, $question);
        if ($documents !== '') {
            $parts[] = "INFORMACIÓN DEL NEGOCIO (horarios, políticas, preguntas frecuentes):\n".$documents;
        }

        return implode("\n\n", $parts);
    }

    private function stockLabel(array $option, string $level): string
    {
        $info = $option['stock'] ?? null;
        if ($level === WhatsAppConnection::STOCK_NONE || $info === null) {
            return '';
        }
        if (! $info['available']) {
            return ' | agotado';
        }
        if ($level === WhatsAppConnection::STOCK_EXACT && $info['managed']) {
            return ' | stock: '.rtrim(rtrim(number_format($info['qty'], 2, '.', ''), '0'), '.');
        }

        return ' | disponible';
    }

    /** Documentos listos del módulo IA que mejor coinciden con la pregunta. */
    private function knowledgeDocuments(int $businessId, string $question): string
    {
        if (! class_exists(\Modules\Ai\Entities\AiKnowledgeDocument::class)) {
            return '';
        }

        $keywords = collect(preg_split('/[^[:alnum:]]+/u', Str::lower(Str::ascii($question))) ?: [])
            ->filter(fn ($w) => mb_strlen($w) >= 4)
            ->unique()
            ->values();

        return \Modules\Ai\Entities\AiKnowledgeDocument::forBusiness($businessId)
            ->whereIn('scope', ['support', 'both'])
            ->where('status', 'ready')
            ->get(['title', 'tags', 'content'])
            ->map(function ($doc) use ($keywords) {
                $haystack = Str::lower(Str::ascii($doc->title.' '.$doc->tags.' '.$doc->content));
                $score = $keywords->filter(fn ($k) => Str::contains($haystack, $k))->count();

                return ['doc' => $doc, 'score' => $score];
            })
            ->sortByDesc('score')
            ->take(3)
            ->map(fn ($item) => '- '.trim((string) $item['doc']->title).': '
                .Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $item['doc']->content))), 800, '...'))
            ->implode("\n");
    }

    /** Últimos mensajes de la conversación (sin el actual), del más antiguo al más reciente. */
    private function history(WhatsAppConversation $conversation, int $currentId): array
    {
        return WhatsAppMessage::where('conversation_id', $conversation->id)
            ->where('id', '<', $currentId)
            ->whereNotNull('body')
            ->whereIn('status', ['processed', 'skipped_manual', 'sent', 'delivered', 'read'])
            ->orderByDesc('id')
            ->limit(self::HISTORY_MESSAGES)
            ->get(['direction', 'body'])
            ->reverse()
            ->map(fn ($m) => [
                'role' => $m->direction === WhatsAppMessage::IN ? 'user' : 'assistant',
                'content' => Str::limit((string) $m->body, 1000, ''),
            ])
            ->values()
            ->all();
    }

    /** @return array{message: string, action: ?array} */
    private function parse(string $raw): array
    {
        $json = trim($raw, "\xEF\xBB\xBF \t\n\r\0\x0B");
        if (preg_match('/```(?:json)?\s*([\s\S]*?)\s*```/i', $json, $m)) {
            $json = trim($m[1]);
        }

        $decoded = json_decode($json, true);
        if (! is_array($decoded) && ($start = strpos($json, '{')) !== false && ($end = strrpos($json, '}')) !== false) {
            $decoded = json_decode(substr($json, $start, $end - $start + 1), true);
        }

        if (is_array($decoded) && array_key_exists('message', $decoded)) {
            $action = is_array($decoded['action'] ?? null) && ! empty($decoded['action']['type']) ? $decoded['action'] : null;

            return ['message' => trim((string) $decoded['message']), 'action' => $action];
        }

        return ['message' => trim($raw), 'action' => null];
    }

    private function mentionsPrice(string $message, array $currency): bool
    {
        $symbol = trim((string) ($currency['symbol'] ?? ''));

        return ($symbol !== '' && Str::contains($message, $symbol)) || preg_match('/\b\d+[\.,]\d{2}\b/', $message) === 1;
    }

    /** WhatsApp usa *negrita* con un solo asterisco; se limpian restos de markdown. */
    private function clean(string $text): string
    {
        $text = preg_replace('/\*\*(.+?)\*\*/s', '*$1*', $text) ?? $text;
        $text = preg_replace('/^#{1,6}\s*/m', '', $text) ?? $text;

        return Str::limit(trim($text), 3900);
    }
}
