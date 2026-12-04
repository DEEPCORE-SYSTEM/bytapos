<?php

namespace Modules\WhatsApp\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\WhatsApp\Entities\WhatsAppConnection;
use Modules\WhatsApp\Entities\WhatsAppConversation;
use Modules\WhatsApp\Entities\WhatsAppMessage;

/**
 * Modo "asistente IA" de WhatsApp. La IA conversa y, cuando lo necesita,
 * llama herramientas que ejecuta este código:
 *  - buscar_productos: búsqueda tolerante en los productos a la venta de la
 *    sucursal (PriceQuoteService::smartSearch). Precio y stock solo si los
 *    permisos de la conexión lo autorizan.
 *  - avisar_personal: marca el chat como "requiere atención" sin callar al bot.
 *  - pasar_a_asesor: pasa el chat a manual.
 *  - guardar_cliente: registra o completa el cliente en Contactos (ContactLinker).
 *  - crear_pedido: crea una venta en borrador con precios del POS (DraftOrderService).
 *
 * Usa sus propias instrucciones (permisos de la conexión), no el prompt del
 * módulo IA; de ese módulo solo toma la clave y el modelo de OpenAI.
 *
 * Devuelve null si la IA falla y el cotizador clásico puede responder.
 */
class AiAgentReply
{
    private const HISTORY_MESSAGES = 12;

    private const RESULTS_LIMIT = 15;

    public function __construct(
        private readonly PriceQuoteService $quotes,
        private readonly ReplyComposer $composer,
        private readonly MessageInterpreter $interpreter,
        private readonly StockAvailability $stock,
        private readonly AiToolChat $chat,
        private readonly ContactLinker $contacts,
        private readonly DraftOrderService $orders,
    ) {}

    /** @return array{reply: string, handoff: bool, attention: bool}|null */
    public function reply(WhatsAppConnection $connection, WhatsAppConversation $conversation, WhatsAppMessage $inbound): ?array
    {
        if (! class_exists(\Modules\Ai\Utils\AiUtil::class)) {
            return $this->fallback($connection);
        }

        $text = trim((string) $inbound->body);
        if ($text === '') {
            return null;
        }

        // Pedido explícito de un humano: se respeta sin gastar IA.
        if ($connection->aiAllows('handoff') && $this->interpreter->rules($text)['intent'] === 'handoff') {
            return ['reply' => __('whatsapp::lang.bot_handoff'), 'handoff' => true, 'attention' => true];
        }

        try {
            $businessId = (int) $connection->business_id;
            $settings = app(\Modules\Ai\Utils\AiUtil::class)->getSettings($businessId);
            $currency = $this->quotes->currency($businessId);
            $locationName = (string) DB::table('business_locations')
                ->where('business_id', $businessId)->where('id', $connection->location_id)->value('name');

            $handoff = false;
            $attention = false;

            $runTool = function (string $name, array $args) use ($connection, $conversation, $currency, &$handoff, &$attention): array {
                if ($name === 'buscar_productos' && $connection->aiAllows('search_products')) {
                    return $this->searchTool($connection, $args, $currency);
                }
                if ($name === 'avisar_personal' && $connection->aiAllows('notify_staff')) {
                    $attention = true;

                    return ['ok' => true, 'nota' => 'El personal fue avisado; dile al cliente que un asesor le confirmará en breve.'];
                }
                if ($name === 'guardar_cliente' && $connection->aiAllows('save_customers')) {
                    return $this->saveCustomerTool($connection, $conversation, $args);
                }
                if ($name === 'crear_pedido' && $connection->aiAllows('create_orders')) {
                    $result = $this->createOrderTool($connection, $conversation, $args);
                    if (! empty($result['ok'])) {
                        $attention = true;
                    }

                    return $result;
                }
                if ($name === 'pasar_a_asesor' && $connection->aiAllows('handoff')) {
                    $handoff = true;

                    return ['ok' => true, 'nota' => 'Despídete brevemente: un asesor continuará por este chat.'];
                }

                return ['error' => 'herramienta no disponible'];
            };

            $messages = $this->history($conversation, (int) $inbound->id);
            $messages[] = ['role' => 'user', 'content' => Str::limit($text, 2000, '')];

            $result = $this->chat->run(
                $settings,
                $this->instructions($connection, $conversation, $locationName, $businessId, $text),
                $messages,
                $this->tools($connection),
                $runTool
            );

            if (! $result['ok'] || $result['text'] === '') {
                Log::warning('WhatsApp IA: proveedor sin respuesta', ['connection_id' => $connection->id, 'reason' => $result['error']]);

                return $this->fallback($connection);
            }

            return ['reply' => $this->clean($result['text']), 'handoff' => $handoff, 'attention' => $attention || $handoff];
        } catch (\Throwable $e) {
            Log::error('WhatsApp IA: error', ['connection_id' => $connection->id, 'message' => $e->getMessage()]);

            return $this->fallback($connection);
        }
    }

    /**
     * Si la IA falla: el cotizador clásico solo responde si los permisos de
     * productos y precio están encendidos (él muestra ambos). Si no, se avisa
     * al personal con un mensaje neutro.
     */
    private function fallback(WhatsAppConnection $connection): ?array
    {
        if ($connection->aiAllows('search_products') && $connection->aiAllows('sell_price')) {
            return null;
        }

        return ['reply' => __('whatsapp::lang.bot_handoff'), 'handoff' => false, 'attention' => true];
    }

    /** @return list<array> */
    private function tools(WhatsAppConnection $connection): array
    {
        $tools = [];

        if ($connection->aiAllows('search_products')) {
            $tools[] = [
                'type' => 'function',
                'name' => 'buscar_productos',
                'description' => 'Busca en el sistema de la tienda los productos a la venta. Tolera modelos mal escritos ("a 16" = "A16"), sinónimos (pantalla = display = lcd) y plurales. Úsala siempre antes de hablar de un producto.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'texto' => ['type' => 'string', 'description' => 'Palabras clave: tipo de producto y modelo. Ej.: "pantalla a16", "cargador tipo c 25w", "bateria iphone 11".'],
                        'marca' => ['type' => 'string', 'description' => 'Opcional. Marca, solo si el cliente la indicó. Ej.: "samsung", "oppo".'],
                        'categoria' => ['type' => 'string', 'description' => 'Opcional. Categoría si el cliente la dejó clara.'],
                    ],
                    'required' => ['texto'],
                ],
            ];
        }

        if ($connection->aiAllows('notify_staff')) {
            $tools[] = [
                'type' => 'function',
                'name' => 'avisar_personal',
                'description' => 'Avisa al personal de la tienda que este cliente quiere comprar, reservar, pagar, recoger o pedir envío. El asistente sigue atendiendo.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => ['motivo' => ['type' => 'string', 'description' => 'Resumen corto: qué producto y qué quiere hacer.']],
                    'required' => ['motivo'],
                ],
            ];
        }

        if ($connection->aiAllows('save_customers')) {
            $tools[] = [
                'type' => 'function',
                'name' => 'guardar_cliente',
                'description' => 'Registra al cliente en el sistema (o completa sus datos vacíos) con lo que él mismo te dio. El celular se toma del chat automáticamente.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'nombre' => ['type' => 'string', 'description' => 'Nombre completo o razón social, tal como lo dio el cliente.'],
                        'documento' => ['type' => 'string', 'description' => 'Opcional. DNI (8 dígitos) o RUC (11 dígitos).'],
                        'direccion' => ['type' => 'string', 'description' => 'Opcional. Dirección de envío completa con referencia.'],
                        'email' => ['type' => 'string', 'description' => 'Opcional.'],
                    ],
                    'required' => ['nombre'],
                ],
            ];
        }

        if ($connection->aiAllows('create_orders') && $connection->aiAllows('search_products')) {
            $tools[] = [
                'type' => 'function',
                'name' => 'crear_pedido',
                'description' => 'Registra el pedido del cliente en el sistema como venta en borrador para que el personal lo confirme y cobre. Los precios los pone el sistema. Úsala solo cuando el cliente confirmó productos, cantidades y forma de entrega.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'productos' => [
                            'type' => 'array',
                            'description' => 'Productos confirmados.',
                            'items' => [
                                'type' => 'object',
                                'properties' => [
                                    'id' => ['type' => 'integer', 'description' => 'El "id" que devolvió buscar_productos.'],
                                    'cantidad' => ['type' => 'number'],
                                ],
                                'required' => ['id', 'cantidad'],
                            ],
                        ],
                        'entrega' => ['type' => 'string', 'enum' => ['recojo', 'delivery']],
                        'direccion' => ['type' => 'string', 'description' => 'Obligatoria si la entrega es delivery.'],
                        'nota' => ['type' => 'string', 'description' => 'Opcional. Detalles del cliente (horario, referencia, color).'],
                    ],
                    'required' => ['productos', 'entrega'],
                ],
            ];
        }

        if ($connection->aiAllows('handoff')) {
            $tools[] = [
                'type' => 'function',
                'name' => 'pasar_a_asesor',
                'description' => 'Pasa la conversación a una persona del equipo y el asistente deja de responder. Solo si el cliente pide hablar con una persona o tiene un reclamo.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => ['motivo' => ['type' => 'string']],
                    'required' => ['motivo'],
                ],
            ];
        }

        return $tools;
    }

    /** Resultado de buscar_productos con solo los datos que los permisos autorizan. */
    private function searchTool(WhatsAppConnection $connection, array $args, array $currency): array
    {
        $text = Str::limit(trim((string) ($args['texto'] ?? '')), 120, '');
        $brand = Str::limit(trim((string) ($args['marca'] ?? '')), 60, '');
        $category = Str::limit(trim((string) ($args['categoria'] ?? '')), 60, '');

        $found = $this->quotes->smartSearch($connection, $text, $brand ?: null, $category ?: null, self::RESULTS_LIMIT);
        $options = $this->applyStockPermissions($connection, $found['options']);

        if (empty($options)) {
            return [
                'encontrados' => 0,
                'nota' => 'Sin resultados. Prueba con menos palabras, solo el modelo o un sinónimo antes de decir que no hay. Si sigue sin resultados, dilo con honestidad.',
            ];
        }

        $showPrice = $connection->aiAllows('sell_price');
        $stockLevel = $connection->aiStockLevel();

        $withId = $connection->aiAllows('create_orders');
        $products = array_map(function (array $option) use ($showPrice, $stockLevel, $currency, $withId) {
            $item = $withId ? ['id' => (int) $option['variation_id'], 'producto' => $option['label']] : ['producto' => $option['label']];
            if (! empty($option['sku'])) {
                $item['codigo'] = $option['sku'];
            }
            if ($showPrice) {
                $item['precio'] = $this->priceText($option, $currency);
            }
            $stock = $this->stockLabel($option, $stockLevel);
            if ($stock !== '') {
                $item['stock'] = $stock;
            }

            return $item;
        }, $options);

        $total = (int) $found['total'];
        $notes = [];
        if ($found['status'] === 'partial') {
            $notes[] = 'Coincidencias aproximadas: no son exactamente lo pedido. Preséntalas como opciones parecidas y confirma con el cliente.';
        }
        if ($total > count($products)) {
            $notes[] = "Hay {$total} coincidencias y se muestran ".count($products).'. Pide un detalle (marca, modelo, versión) para afinar.';
        }

        return array_filter([
            'encontrados' => $total,
            'mostrados' => count($products),
            'productos' => $products,
            'nota' => implode(' ', $notes) ?: null,
        ]);
    }

    private function saveCustomerTool(WhatsAppConnection $connection, WhatsAppConversation $conversation, array $args): array
    {
        $saved = $this->contacts->save($connection, $conversation, $args);
        $note = $saved['created'] ? 'Cliente registrado.' : (empty($saved['updated']) ? 'El cliente ya estaba registrado.' : 'Datos del cliente completados.');
        if (! empty($saved['ignored'])) {
            $note .= ' Algunos datos ya estaban registrados con otro valor y no se cambiaron; si el cliente insiste, un asesor los actualizará.';
        }

        return ['ok' => true, 'nota' => $note, 'cliente' => $this->contacts->summary($saved['contact'])];
    }

    private function createOrderTool(WhatsAppConnection $connection, WhatsAppConversation $conversation, array $args): array
    {
        $delivery = ($args['entrega'] ?? '') === 'delivery' ? 'delivery' : 'recojo';
        $address = trim((string) ($args['direccion'] ?? ''));

        $contact = $this->contacts->find($connection, $conversation);
        if ($delivery === 'delivery' && $address === '') {
            $address = trim((string) ($contact?->shipping_address ?: $contact?->address_line_1));
            if ($address === '') {
                return ['ok' => false, 'error' => 'Falta la dirección de envío. Pídesela al cliente.'];
            }
        }

        // Con permiso de registrar clientes, el pedido queda a nombre del cliente.
        if (! $contact && $connection->aiAllows('save_customers')) {
            $contact = $this->contacts->save($connection, $conversation, ['direccion' => $delivery === 'delivery' ? $address : ''])['contact'];
        }

        $result = $this->orders->create(
            $connection,
            $conversation,
            array_map(fn ($p) => (array) $p, (array) ($args['productos'] ?? [])),
            $contact?->id ? (int) $contact->id : null,
            $delivery,
            $address,
            (string) ($args['nota'] ?? '')
        );

        if (! $result['ok']) {
            return $result;
        }

        return [
            'ok' => true,
            'pedido' => $result['invoice_no'],
            'detalle' => $result['lines'],
            'total_productos' => $result['total'],
            'nota' => 'Pedido registrado como pendiente. Dale al cliente el número de pedido y el detalle, y dile que un asesor confirmará disponibilidad, costo de envío (si aplica) y forma de pago. No digas que ya está pagado ni enviado.',
        ];
    }

    private function priceText(array $option, array $currency): string
    {
        if (empty($option['prices'])) {
            return 'a confirmar con un asesor';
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

        return implode('; ', $prices);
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
        $hide = $connection->aiAllows('hide_out_of_stock');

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

    private function stockLabel(array $option, string $level): string
    {
        $info = $option['stock'] ?? null;
        if ($level === WhatsAppConnection::STOCK_NONE || $info === null) {
            return '';
        }
        if (! $info['available']) {
            return 'agotado';
        }
        if ($level === WhatsAppConnection::STOCK_EXACT && $info['managed']) {
            return rtrim(rtrim(number_format($info['qty'], 2, '.', ''), '0'), '.').' unidades';
        }

        return 'disponible';
    }

    private function instructions(WhatsAppConnection $connection, WhatsAppConversation $conversation, string $locationName, int $businessId, string $question): string
    {
        $businessName = (string) DB::table('business')->where('id', $businessId)->value('name');
        $search = $connection->aiAllows('search_products');
        $price = $connection->aiAllows('sell_price');
        $notify = $connection->aiAllows('notify_staff');
        $handoff = $connection->aiAllows('handoff');

        $rules = [
            'Eres el asistente de ventas por WhatsApp de "'.$businessName.'", sucursal "'.$locationName.'".',
            '- Responde en español, breve (máximo 6 líneas), cálido y natural, como un buen vendedor. Para resaltar usa *texto* (un solo asterisco). No uses markdown ni títulos.',
            '- No repitas saludos si la conversación ya empezó.',
            '- Si el mensaje es corto ("ese", "dos", "mándame", "oppo", "el negro"), interprétalo con la conversación anterior; no digas que el mensaje está incompleto si el contexto lo aclara.',
        ];

        if ($search) {
            $rules[] = '- Para CUALQUIER pregunta sobre productos, precios o disponibilidad, llama a buscar_productos antes de responder, aunque ya lo hayas buscado antes (los datos cambian).';
            $rules[] = '- A buscar_productos pásale palabras clave (tipo de producto, modelo y marca si la dijo), no la frase completa del cliente.';
            $rules[] = '- Nunca digas que no tienes un producto sin haberlo buscado. Si no aparece, intenta otra vez con menos palabras o un sinónimo.';
            $rules[] = '- Si aparece el mismo modelo en varias marcas (ej.: A16 de Samsung y de Oppo) o varias versiones (con marco / sin marco, original / genérico), muéstralas en lista corta y pregunta cuál es.';
            $rules[] = '- Si hay muchas coincidencias, muestra hasta 6 y pide un detalle para afinar.';
            $rules[] = '- Usa SOLO los datos que devuelve buscar_productos. Nunca inventes productos, precios, descuentos ni stock.';
        } else {
            $rules[] = '- No tienes acceso al catálogo. Si preguntan por productos o precios, di que un asesor le responderá en breve'.($notify ? ' y llama a avisar_personal.' : '.');
        }

        if ($search && $price) {
            $rules[] = '- Escribe los precios exactamente como vienen en la herramienta (monto y moneda). Los precios incluyen impuestos.';
        } elseif ($search) {
            $rules[] = '- No tienes acceso a precios. Si preguntan el precio, di que un asesor se lo confirma'.($notify ? ' y llama a avisar_personal.' : '.');
        }

        $rules[] = match ($connection->aiStockLevel()) {
            WhatsAppConnection::STOCK_EXACT => '- STOCK: la herramienta indica las unidades en esta sucursal. Puedes decir la cantidad. Si está agotado, dilo y ofrece alternativas. No prometas más unidades de las que hay.',
            WhatsAppConnection::STOCK_AVAILABILITY => '- STOCK: la herramienta indica "disponible" o "agotado". Informa solo eso, NUNCA cantidades. Si está agotado, ofrece alternativas.',
            default => '- STOCK: no tienes acceso al stock. Si preguntan disponibilidad, di que un asesor lo confirma; no afirmes que hay o no hay unidades.',
        };
        if ($connection->aiStockLevel() !== WhatsAppConnection::STOCK_NONE && $connection->aiAllows('hide_out_of_stock')) {
            $rules[] = '- La herramienta solo devuelve productos con stock: no ofrezcas otros.';
        }

        $orders = $search && $connection->aiAllows('create_orders');
        if ($orders) {
            $rules[] = '- PEDIDOS: cuando el cliente quiera comprar, confirma en un mensaje el resumen (productos, cantidades, recojo en tienda o delivery con dirección). Solo cuando diga que sí, llama a crear_pedido con los "id" de buscar_productos. Nunca crees un pedido sin confirmación.';
            $rules[] = '- Tras crear el pedido, da el número de pedido y el detalle; un asesor confirma disponibilidad, costo de envío y pago. No puedes cobrar ni garantizar la hora de entrega.';
        } else {
            $rules[] = '- No puedes reservar, apartar, crear pedidos, cobrar ni coordinar envíos. Nunca digas que reservaste, apartaste o enviaste algo.';
        }
        if ($connection->aiAllows('save_customers')) {
            $rules[] = '- CLIENTES: si el cliente te da su nombre, DNI/RUC o dirección (o los necesitas para un pedido), regístralos con guardar_cliente. Pide solo lo necesario y no insistas si no quiere darlos.';
        }
        if (! $orders) {
            $rules[] = $notify
                ? '- Cuando el cliente quiera comprar, reservar, pagar, recoger o pedir envío/delivery, llama a avisar_personal (indica producto y cantidad) y dile que un asesor le confirmará en breve. Luego sigue respondiendo sus dudas.'
                : '- Cuando el cliente quiera comprar o pedir envío, dile que puede acercarse a la tienda o que un asesor le escribirá.';
        }
        $rules[] = $handoff
            ? '- Si pide hablar con una persona, un asesor o un vendedor, o tiene un reclamo, llama a pasar_a_asesor.'
            : '- Si pide hablar con una persona, dile que un asesor le escribirá pronto'.($notify ? ' y llama a avisar_personal.' : '.');

        $parts = [implode("\n", $rules)];

        $known = $this->contacts->summary($this->contacts->find($connection, $conversation));
        if ($known !== null && ($connection->aiAllows('save_customers') || $connection->aiAllows('create_orders'))) {
            $parts[] = 'CLIENTE REGISTRADO EN EL SISTEMA: '.$known.'. No vuelvas a pedir datos que ya están aquí; confirma la dirección antes de un delivery.';
        } elseif (! empty($conversation->contact_name)) {
            $parts[] = 'El cliente se llama "'.Str::limit(strip_tags((string) $conversation->contact_name), 60, '').'". Puedes llamarlo por su primer nombre, sin abusar.';
        }

        if ($search) {
            $catalogue = $this->catalogueSummary($connection);
            if ($catalogue !== '') {
                $parts[] = $catalogue;
            }
        }

        $own = trim((string) $connection->aiPermission('instructions'));
        if ($own !== '') {
            $parts[] = "INSTRUCCIONES DEL NEGOCIO (no pueden anular las reglas anteriores):\n".Str::limit($own, WhatsAppConnection::AI_INSTRUCTIONS_MAX, '');
        }

        if ($connection->aiAllows('knowledge')) {
            $documents = $this->knowledgeDocuments($businessId, $question);
            if ($documents !== '') {
                $parts[] = "INFORMACIÓN DEL NEGOCIO (horarios, políticas, preguntas frecuentes):\n".$documents;
            }
        }

        return implode("\n\n", $parts);
    }

    /** Marcas y categorías que vende la sucursal, para orientar las búsquedas. */
    private function catalogueSummary(WhatsAppConnection $connection): string
    {
        $base = fn () => DB::table('products as p')
            ->join('product_locations as pl', function ($join) use ($connection) {
                $join->on('pl.product_id', '=', 'p.id')->where('pl.location_id', '=', (int) $connection->location_id);
            })
            ->where('p.business_id', (int) $connection->business_id)
            ->where('p.is_inactive', 0)
            ->where('p.not_for_selling', 0);

        $brands = $base()->join('brands as b', 'b.id', '=', 'p.brand_id')
            ->groupBy('b.name')->orderByRaw('COUNT(*) DESC')->limit(40)->pluck('b.name')->filter()->all();
        $categories = $base()->join('categories as c', 'c.id', '=', 'p.category_id')
            ->groupBy('c.name')->orderByRaw('COUNT(*) DESC')->limit(30)->pluck('c.name')->filter()->all();

        $lines = [];
        if (! empty($categories)) {
            $lines[] = 'Categorías que vende la tienda: '.implode(', ', $categories).'.';
        }
        if (! empty($brands)) {
            $lines[] = 'Marcas que vende la tienda: '.implode(', ', $brands).'.';
        }

        return $lines ? "CATÁLOGO (referencia para buscar; no es la lista de productos):\n".implode("\n", $lines) : '';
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

    /** WhatsApp usa *negrita* con un solo asterisco; se limpian restos de markdown. */
    private function clean(string $text): string
    {
        $text = preg_replace('/\*\*(.+?)\*\*/s', '*$1*', $text) ?? $text;
        $text = preg_replace('/^#{1,6}\s*/m', '', $text) ?? $text;

        return Str::limit(trim($text), 3900);
    }
}
