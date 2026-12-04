<?php

namespace Modules\WhatsApp\Services;

use App\Utils\TransactionUtil;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\WhatsApp\Entities\WhatsAppConnection;
use Modules\WhatsApp\Entities\WhatsAppConversation;

/**
 * Permiso "Crear pedido": registra lo que el cliente pidió por WhatsApp como
 * VENTA EN BORRADOR (Ventas → Borradores). Reglas:
 *  - Productos y precios salen del POS (PriceQuoteService), nunca de la IA.
 *  - Solo productos simples o variables a la venta en la sucursal.
 *  - Un borrador no cobra, no factura y no mueve stock: el personal lo revisa
 *    y lo convierte en venta desde el POS.
 *  - Límite de pedidos por chat al día para evitar abusos.
 */
class DraftOrderService
{
    private const MAX_ITEMS = 10;

    private const MAX_QUANTITY = 999;

    private const MAX_ORDERS_PER_DAY = 3;

    public function __construct(
        private readonly PriceQuoteService $quotes,
        private readonly TransactionUtil $transactionUtil,
        private readonly ReplyComposer $composer,
    ) {}

    /**
     * @param  list<array{id: int|string, cantidad: int|float|string}>  $items
     * @return array{ok: bool, error?: string, invoice_no?: string, total?: string, lines?: list<string>, transaction_id?: int}
     */
    public function create(WhatsAppConnection $connection, WhatsAppConversation $conversation, array $items, ?int $contactId, string $delivery, string $address, string $note): array
    {
        $businessId = (int) $connection->business_id;
        $locationId = (int) $connection->location_id;
        $userId = $connection->orderUserId();
        if (! $userId || ! $locationId) {
            return ['ok' => false, 'error' => 'Pedidos no configurados en la tienda. Dile al cliente que un asesor tomará su pedido.'];
        }

        $tag = 'WhatsApp chat #'.$conversation->id;
        $today = DB::table('transactions')->where('business_id', $businessId)->where('source', 'whatsapp')
            ->where('staff_note', 'like', $tag.' %')->where('created_at', '>=', now()->subDay())->count();
        if ($today >= self::MAX_ORDERS_PER_DAY) {
            return ['ok' => false, 'error' => 'Este chat ya tiene varios pedidos hoy. Dile al cliente que un asesor revisará sus pedidos.'];
        }

        // Agrupa cantidades por producto y valida.
        $wanted = [];
        foreach (array_slice($items, 0, self::MAX_ITEMS) as $item) {
            $id = (int) ($item['id'] ?? 0);
            $qty = (float) ($item['cantidad'] ?? 0);
            if ($id > 0 && $qty > 0) {
                $wanted[$id] = min(self::MAX_QUANTITY, ($wanted[$id] ?? 0) + $qty);
            }
        }
        if (empty($wanted)) {
            return ['ok' => false, 'error' => 'No hay productos válidos. Usa el "id" que devuelve buscar_productos y una cantidad mayor a 0.'];
        }

        $options = collect($this->quotes->quoteVariations($connection, array_keys($wanted)))->keyBy('variation_id');
        $missing = array_diff(array_keys($wanted), $options->keys()->all());
        if (! empty($missing)) {
            return ['ok' => false, 'error' => 'Algún producto ya no está a la venta en esta sucursal (id '.implode(', ', $missing).'). Vuelve a buscarlo.'];
        }

        $rows = DB::table('variations as v')->join('products as p', 'p.id', '=', 'v.product_id')
            ->leftJoin('tax_rates as t', 't.id', '=', 'p.tax')
            ->whereIn('v.id', array_keys($wanted))
            ->get(['v.id', 'p.id as product_id', 'p.type', 'p.tax as tax_id', 't.amount as tax_rate'])
            ->keyBy('id');

        $products = [];
        $lines = [];
        $total = 0.0;
        $currency = $this->quotes->currency($businessId);

        foreach ($wanted as $variationId => $qty) {
            $row = $rows->get($variationId);
            $option = $options->get($variationId);
            if (! $row || ! in_array($row->type, ['single', 'variable'], true)) {
                return ['ok' => false, 'error' => 'El producto "'.($option['label'] ?? $variationId).'" no se puede pedir por WhatsApp (es un combo). Dile que un asesor lo atenderá.'];
            }
            $price = $this->pickPrice($option['prices'] ?? []);
            if ($price === null) {
                return ['ok' => false, 'error' => 'El producto "'.$option['label'].'" no tiene precio configurado. Dile que un asesor confirmará el precio.'];
            }

            $rate = max(0.0, (float) ($row->tax_rate ?? 0)) / 100;
            $baseExc = (float) $price['amount'] / (1 + $rate);
            $discountType = null;
            $discountValue = 0.0;
            $netExc = $baseExc;
            if (! empty($price['discount']) && in_array($price['discount']['type'], ['percentage', 'fixed'], true)) {
                $discountType = $price['discount']['type'];
                $discountValue = (float) $price['discount']['value'];
                $netExc = $discountType === 'percentage'
                    ? $baseExc * (100 - min($discountValue, 100)) / 100
                    : max(0.0, $baseExc - $discountValue);
            }
            $itemTax = $netExc * $rate;
            $incTax = $netExc + $itemTax;

            $products[] = [
                'product_id' => (int) $row->product_id,
                'variation_id' => (int) $variationId,
                'quantity' => $qty,
                'unit_price' => round($baseExc, 4),
                'unit_price_inc_tax' => round($incTax, 4),
                'item_tax' => round($itemTax, 4),
                'tax_id' => $row->tax_id ?: null,
                'line_discount_type' => $discountType,
                'line_discount_amount' => round($discountValue, 4),
                'enable_stock' => 0,
            ];
            $lineTotal = $incTax * $qty;
            $total += $lineTotal;
            $lines[] = rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.').' x '.$option['label'].' = '.$this->composer->money($lineTotal, $currency);
        }

        $contactId = $contactId ?: (int) DB::table('contacts')->where('business_id', $businessId)->where('is_default', 1)->value('id');
        if (! $contactId) {
            return ['ok' => false, 'error' => 'La tienda no tiene cliente por defecto. Dile que un asesor tomará su pedido.'];
        }

        $isDelivery = $delivery === 'delivery';
        $address = Str::limit(trim(strip_tags($address)), 250, '');
        $note = Str::limit(trim(strip_tags($note)), 300, '');
        $phone = '+'.$conversation->wa_id;

        $transaction = DB::transaction(function () use ($businessId, $locationId, $userId, $contactId, $products, $total, $isDelivery, $address, $note, $tag, $phone) {
            $input = [
                'location_id' => $locationId,
                'status' => 'draft',
                'contact_id' => $contactId,
                'transaction_date' => now()->format('Y-m-d H:i:s'),
                'discount_type' => 'fixed',
                'discount_amount' => 0,
                'final_total' => round($total, 4),
                'source' => 'whatsapp',
                'is_quotation' => 0,
                'sale_note' => trim('Pedido por WhatsApp '.$phone.($note !== '' ? '. '.$note : '')),
                'staff_note' => $tag.' ('.$phone.') - creado por el asistente IA. Verificar precio, stock y pago antes de finalizar.',
                'shipping_details' => $isDelivery ? 'Delivery solicitado por WhatsApp' : 'Recojo en tienda',
                'shipping_address' => $isDelivery && $address !== '' ? $address : null,
                'shipping_status' => $isDelivery ? 'ordered' : null,
                'shipping_charges' => 0,
            ];
            $invoiceTotal = ['total_before_tax' => round($total, 4), 'tax' => 0];

            $transaction = $this->transactionUtil->createSellTransaction($businessId, $input, $invoiceTotal, $userId, false);
            $this->transactionUtil->createOrUpdateSellLines($transaction, $products, $locationId, false, null, [], false);

            return $transaction;
        });

        activity('whatsapp')->performedOn($transaction)
            ->withProperties(['business_id' => $businessId, 'conversation_id' => (int) str_replace('WhatsApp chat #', '', $tag)])
            ->log('ai_draft_order_created');

        return [
            'ok' => true,
            'transaction_id' => (int) $transaction->id,
            'invoice_no' => (string) $transaction->invoice_no,
            'total' => $this->composer->money($total, $currency),
            'lines' => $lines,
        ];
    }

    /** Precio regular de la sucursal si está autorizado; si no, la primera lista autorizada. */
    private function pickPrice(array $prices): ?array
    {
        foreach ($prices as $price) {
            if (($price['list'] ?? null) === 'default') {
                return $price;
            }
        }

        return $prices[0] ?? null;
    }
}
