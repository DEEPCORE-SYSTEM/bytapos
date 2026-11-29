<?php

namespace Modules\Ecommerce\Services;

use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\Contact;
use App\Models\Variation;
use App\Models\VariationLocationDetails;
use App\Utils\NotificationUtil;
use App\Utils\ProductUtil;
use App\Utils\TransactionUtil;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Ecommerce\Entities\EcommerceInventoryReservation;
use Modules\Ecommerce\Entities\EcommerceOrder;
use Modules\Ecommerce\Entities\EcommerceOrderSale;
use Modules\Ecommerce\Utils\EcommerceUtil;

/**
 * Flujo de pedidos de la tienda única de empresa.
 *
 * - El cliente ve un catálogo y un carrito de toda la empresa.
 * - Al confirmar, cada producto se asigna a una o varias sucursales con stock
 *   y se reserva allí (ecommerce_inventory_reservations.location_id).
 * - Al aprobar el pago se crea una venta por sucursal, que descuenta su propio
 *   inventario; todas quedan enlazadas al pedido en ecommerce_order_sales.
 */
class EcommerceOrderWorkflow
{
    public function __construct(
        protected EcommerceUtil $ecommerceUtil,
        protected TransactionUtil $transactionUtil,
        protected ProductUtil $productUtil,
        protected NotificationUtil $notificationUtil
    ) {
    }

    /**
     * Cantidad reservada (pedidos activos) de una variación en una o varias sucursales.
     *
     * @param  int|int[]  $locationIds
     */
    public function reservedQuantity(int $variationId, int|array $locationIds, ?int $exceptOrderId = null): float
    {
        return (float) $this->activeReservationsQuery()
            ->where('variation_id', $variationId)
            ->whereIn('location_id', (array) $locationIds)
            ->when($exceptOrderId, fn ($query) => $query->where('ecommerce_order_id', '!=', $exceptOrderId))
            ->sum('quantity');
    }

    /**
     * Reservas activas de la empresa agrupadas como [variation_id][location_id] => cantidad.
     * Permite calcular disponibilidad del catálogo con una sola consulta.
     */
    public function reservedQuantityMap(int $businessId): array
    {
        $map = [];

        $this->activeReservationsQuery()
            ->where('business_id', $businessId)
            ->selectRaw('variation_id, location_id, SUM(quantity) as reserved')
            ->groupBy('variation_id', 'location_id')
            ->get()
            ->each(function ($row) use (&$map) {
                $map[(int) $row->variation_id][(int) $row->location_id] = (float) $row->reserved;
            });

        return $map;
    }

    /**
     * @param  BusinessLocation  $primaryLocation  Sucursal principal de la tienda (desempate y productos sin control de stock).
     * @param  int[]  $locationIds  Sucursales habilitadas para el e-commerce.
     */
    public function createPendingOrder(
        Business $business,
        BusinessLocation $primaryLocation,
        array $locationIds,
        array $settings,
        array $validated,
        array $cart,
        array $summary,
        Contact $contact
    ): EcommerceOrder {
        return DB::transaction(function () use ($business, $primaryLocation, $locationIds, $settings, $validated, $cart, $summary, $contact) {
            $expiresAt = now()->addHours(24);
            $this->releaseExpiredReservations($business->id);

            $allocations = $this->allocateCart($business, $cart, $locationIds, (int) $primaryLocation->id);

            // La sucursal "principal" del pedido es la que despacha más unidades.
            $orderLocationId = (int) collect($allocations)
                ->groupBy('location_id')
                ->map(fn ($rows) => $rows->sum('quantity'))
                ->sortDesc()
                ->keys()
                ->first() ?: (int) $primaryLocation->id;

            $order = EcommerceOrder::create([
                'business_id' => $business->id,
                'location_id' => $orderLocationId,
                'contact_id' => $contact->id,
                'transaction_id' => null,
                'order_number' => $this->ecommerceUtil->buildOrderNumber($settings),
                'status' => 'pending_payment',
                'payment_status' => 'pending',
                'payment_method' => $validated['payment_method'],
                'payment_reference' => $validated['payment_reference'] ?? null,
                'customer_name' => $validated['customer_name'],
                'customer_email' => $validated['customer_email'] ?? null,
                'customer_phone' => $validated['customer_phone'],
                'customer_address' => $validated['customer_address'],
                'notes' => $validated['notes'] ?? null,
                'currency_code' => optional($business->currency)->code,
                'subtotal' => $summary['subtotal'],
                'total' => $summary['total'],
                'items' => array_values($cart),
                'placed_at' => now(),
                'reservation_expires_at' => $expiresAt,
            ]);

            foreach ($allocations as $allocation) {
                EcommerceInventoryReservation::create([
                    'ecommerce_order_id' => $order->id,
                    'business_id' => $business->id,
                    'location_id' => $allocation['location_id'],
                    'product_id' => $allocation['product_id'],
                    'variation_id' => $allocation['variation_id'],
                    'quantity' => $allocation['quantity'],
                    'status' => 'active',
                    'expires_at' => $expiresAt,
                ]);
            }

            return $order;
        }, 3);
    }

    public function approvePayment(EcommerceOrder $order, int $reviewerId): EcommerceOrder
    {
        return DB::transaction(function () use ($order, $reviewerId) {
            $order = EcommerceOrder::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->status !== 'payment_review' || empty($order->payment_proof_path)) {
                throw ValidationException::withMessages([
                    'payment' => 'Este pedido no tiene un comprobante pendiente de revisión.',
                ]);
            }

            if (! empty($order->transaction_id)) {
                return $order;
            }

            $business = Business::with('currency')->findOrFail($order->business_id);
            $contact = Contact::where('business_id', $business->id)->findOrFail($order->contact_id);
            $reservations = $order->reservations()->where('status', 'active')->lockForUpdate()->get();

            if ($reservations->isEmpty()) {
                throw ValidationException::withMessages(['stock' => 'La reserva de este pedido ya no está activa.']);
            }

            $byLocation = $reservations->groupBy(fn ($reservation) => (int) $reservation->location_id);
            $locations = BusinessLocation::where('business_id', $business->id)
                ->whereIn('id', $byLocation->keys()->all())
                ->get()
                ->keyBy('id');

            // Validar stock físico en cada sucursal antes de crear cualquier venta.
            foreach ($byLocation as $locationId => $locationReservations) {
                if (! $locations->has($locationId)) {
                    throw ValidationException::withMessages(['stock' => 'Una de las sucursales asignadas a este pedido ya no existe.']);
                }

                foreach ($locationReservations->groupBy('variation_id') as $variationId => $rows) {
                    $variation = $this->lockVariationStock($business->id, [(int) $locationId], (int) $variationId);
                    $physical = (float) $variation->variation_location_details->sum('qty_available');
                    $required = (float) $rows->sum('quantity');

                    if (! $this->ecommerceUtil->allowsOverselling($business) && ! empty($variation->product->enable_stock) && $physical < $required) {
                        throw ValidationException::withMessages([
                            'stock' => "Stock físico insuficiente para {$variation->product->name} en {$locations[$locationId]->name}.",
                        ]);
                    }
                }
            }

            $prices = collect($order->items ?? [])->mapWithKeys(fn ($item) => [(int) $item['variation_id'] => (float) $item['price']]);

            // La sucursal principal del pedido se procesa primero para que su venta
            // quede como transacción de referencia (compatibilidad con el panel).
            $orderedLocationIds = $byLocation->keys()
                ->sortBy(fn ($locationId) => (int) $locationId === (int) $order->location_id ? 0 : 1)
                ->values();

            $primaryTransactionId = null;
            foreach ($orderedLocationIds as $locationId) {
                $lines = $byLocation[$locationId]
                    ->groupBy('variation_id')
                    ->map(fn ($rows, $variationId) => [
                        'variation_id' => (int) $variationId,
                        'quantity' => (float) $rows->sum('quantity'),
                        'price' => (float) ($prices[(int) $variationId] ?? 0),
                    ])
                    ->values()
                    ->all();

                $transaction = $this->createLinkedSale($business, $locations[$locationId], $order, $contact, $lines);

                EcommerceOrderSale::create([
                    'ecommerce_order_id' => $order->id,
                    'business_id' => $business->id,
                    'location_id' => (int) $locationId,
                    'transaction_id' => $transaction->id,
                    'total' => (float) $transaction->final_total,
                ]);

                $primaryTransactionId ??= $transaction->id;
            }

            $reservations->each(function ($reservation) {
                $reservation->status = 'converted';
                $reservation->converted_at = now();
                $reservation->save();
            });

            $order->transaction_id = $primaryTransactionId;
            $order->status = 'confirmed';
            $order->payment_status = 'paid';
            $order->payment_reviewed_at = now();
            $order->payment_reviewed_by = $reviewerId;
            $order->payment_rejection_reason = null;
            $order->confirmed_at = now();
            $order->status_updated_by = $reviewerId;
            $order->save();

            return $order->fresh(['transaction', 'reservations', 'sales.transaction', 'sales.location']);
        }, 3);
    }

    public function release(EcommerceOrder $order, string $status = 'released'): void
    {
        $order->reservations()->where('status', 'active')->update([
            'status' => $status,
            'released_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function releaseExpiredReservations(?int $businessId = null, ?int $locationId = null): int
    {
        $query = EcommerceInventoryReservation::query()
            ->whereHas('order', fn ($orderQuery) => $orderQuery->whereIn('status', ['pending_payment', 'payment_rejected']))
            ->where('status', 'active')
            ->where('expires_at', '<=', now())
            ->when($businessId, fn ($q) => $q->where('business_id', $businessId))
            ->when($locationId, fn ($q) => $q->where('location_id', $locationId));

        $orderIds = (clone $query)->pluck('ecommerce_order_id')->unique();
        $count = $query->update(['status' => 'expired', 'released_at' => now(), 'updated_at' => now()]);

        if ($orderIds->isNotEmpty()) {
            EcommerceOrder::whereIn('id', $orderIds)
                ->where('status', 'pending_payment')
                ->update(['status' => 'expired', 'updated_at' => now()]);
        }

        return $count;
    }

    private function activeReservationsQuery()
    {
        return EcommerceInventoryReservation::query()
            ->whereHas('order', fn ($query) => $query->whereNotIn('status', ['cancelled', 'expired']))
            ->where('status', 'active')
            ->where(function ($query) {
                $query->where('expires_at', '>', now())
                    ->orWhereHas('order', fn ($orderQuery) => $orderQuery->where('status', 'payment_review'));
            });
    }

    /**
     * Reparte cada línea del carrito entre las sucursales con stock.
     *
     * 1. Si una sola sucursal cubre todo el carrito, se usa esa (prioridad a la principal).
     * 2. Si no, cada producto se toma de las sucursales con más stock disponible,
     *    dividiendo la cantidad si hace falta.
     * Productos sin control de stock (o con sobreventa permitida) se asignan a la
     * sucursal que más productos despacha, o a la principal.
     *
     * @return array<int, array{location_id:int, product_id:int, variation_id:int, quantity:float}>
     */
    private function allocateCart(Business $business, array $cart, array $locationIds, int $primaryLocationId): array
    {
        $allowOverselling = $this->ecommerceUtil->allowsOverselling($business);
        $locationIds = collect($locationIds)->map(fn ($id) => (int) $id)
            ->sortBy(fn ($id) => $id === $primaryLocationId ? 0 : 1)
            ->values()
            ->all();

        if (empty($locationIds)) {
            throw ValidationException::withMessages(['stock' => 'La tienda no tiene sucursales habilitadas para despachar pedidos.']);
        }

        $stockLines = [];
        $freeLines = [];

        foreach ($cart as $item) {
            $variation = $this->lockVariationStock($business->id, $locationIds, (int) $item['variation_id']);
            $line = [
                'product_id' => (int) $item['product_id'],
                'variation_id' => (int) $variation->id,
                'name' => (string) $variation->product->name,
                'quantity' => (float) $item['quantity'],
            ];

            if ($allowOverselling || empty($variation->product->enable_stock)) {
                $freeLines[] = $line;

                continue;
            }

            $available = [];
            foreach ($locationIds as $locationId) {
                $physical = (float) $variation->variation_location_details->where('location_id', $locationId)->sum('qty_available');
                $available[$locationId] = max(0, $physical - $this->lockedReservedQuantity($variation->id, $locationId));
            }
            $line['available'] = $available;
            $stockLines[] = $line;
        }

        $allocations = [];

        // 1) Una sola sucursal que cubra todos los productos con stock.
        $singleLocationId = null;
        foreach ($locationIds as $locationId) {
            $coversAll = collect($stockLines)->every(fn ($line) => $line['available'][$locationId] >= $line['quantity']);
            if ($coversAll) {
                $singleLocationId = $locationId;
                break;
            }
        }

        if (! empty($stockLines) && $singleLocationId !== null) {
            foreach ($stockLines as $line) {
                $allocations[] = $this->allocationRow($singleLocationId, $line, $line['quantity']);
            }
        } else {
            // 2) Repartir por producto entre las sucursales con más stock.
            foreach ($stockLines as $line) {
                $totalAvailable = array_sum($line['available']);
                if ($line['quantity'] > $totalAvailable) {
                    throw ValidationException::withMessages([
                        'quantity' => "Solo hay {$totalAvailable} unidad(es) disponibles de {$line['name']} considerando los pedidos reservados.",
                    ]);
                }

                $candidates = $line['available'];
                uksort($candidates, function ($a, $b) use ($candidates, $primaryLocationId) {
                    if ($candidates[$a] === $candidates[$b]) {
                        return ($a === $primaryLocationId ? -1 : ($b === $primaryLocationId ? 1 : $a <=> $b));
                    }

                    return $candidates[$b] <=> $candidates[$a];
                });

                $pending = $line['quantity'];
                foreach ($candidates as $locationId => $availableQty) {
                    if ($pending <= 0) {
                        break;
                    }
                    if ($availableQty <= 0) {
                        continue;
                    }
                    $take = min($pending, $availableQty);
                    $allocations[] = $this->allocationRow((int) $locationId, $line, $take);
                    $pending -= $take;
                }
            }
        }

        if (! empty($freeLines)) {
            $freeLocationId = (int) (collect($allocations)
                ->groupBy('location_id')
                ->map(fn ($rows) => $rows->count())
                ->sortDesc()
                ->keys()
                ->first() ?? $primaryLocationId);

            foreach ($freeLines as $line) {
                $allocations[] = $this->allocationRow($freeLocationId, $line, $line['quantity']);
            }
        }

        return $allocations;
    }

    private function allocationRow(int $locationId, array $line, float $quantity): array
    {
        return [
            'location_id' => $locationId,
            'product_id' => $line['product_id'],
            'variation_id' => $line['variation_id'],
            'quantity' => $quantity,
        ];
    }

    private function lockedReservedQuantity(int $variationId, int $locationId): float
    {
        return (float) EcommerceInventoryReservation::query()
            ->where('variation_id', $variationId)
            ->where('location_id', $locationId)
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->lockForUpdate()
            ->get()
            ->sum('quantity');
    }

    private function lockVariationStock(int $businessId, array $locationIds, int $variationId): Variation
    {
        VariationLocationDetails::where('variation_id', $variationId)
            ->whereIn('location_id', $locationIds)
            ->lockForUpdate()
            ->get();

        return Variation::whereKey($variationId)
            ->whereHas('product', fn ($query) => $query->where('business_id', $businessId))
            ->with(['product', 'variation_location_details' => fn ($query) => $query->whereIn('location_id', $locationIds)])
            ->firstOrFail();
    }

    /**
     * Crea la venta de una sucursal con las líneas que despacha y descuenta su stock.
     *
     * @param  array<int, array{variation_id:int, quantity:float, price:float}>  $lines
     */
    private function createLinkedSale(Business $business, BusinessLocation $location, EcommerceOrder $order, Contact $contact, array $lines)
    {
        $variationIds = collect($lines)->pluck('variation_id')->all();
        $variations = Variation::whereIn('id', $variationIds)->with('product')->get()->keyBy('id');
        $products = [];
        $total = 0.0;

        foreach ($lines as $line) {
            $variation = $variations->get((int) $line['variation_id']);
            if (! $variation || ! $variation->product) {
                throw ValidationException::withMessages(['product' => 'Uno de los productos del pedido ya no existe.']);
            }

            $total += $line['price'] * $line['quantity'];
            $products[] = [
                'product_id' => $variation->product_id,
                'variation_id' => $variation->id,
                'quantity' => (float) $line['quantity'],
                'unit_price_before_discount' => (float) $line['price'],
                'unit_price' => (float) $line['price'],
                'unit_price_inc_tax' => (float) $line['price'],
                'item_tax' => 0,
                'tax_id' => null,
                'enable_stock' => (int) $variation->product->enable_stock,
                'product_type' => $variation->product->type,
                'combo' => [],
            ];
        }

        $total = round($total, 4);

        $data = [
            'location_id' => $location->id,
            'contact_id' => $contact->id,
            'final_total' => $total,
            'status' => 'final',
            'transaction_date' => now(),
            'customer_group_id' => $contact->customer_group_id,
            'tax_rate_id' => null,
            'sale_note' => trim('Pedido web '.$order->order_number.'. '.(string) $order->notes),
            'shipping_address' => $order->customer_address,
            'shipping_status' => 'ordered',
            'products' => $products,
            'is_created_from_api' => 1,
            'is_direct_sale' => 1,
            'source' => 'ecommerce',
            'discount_type' => 'fixed',
            'discount_amount' => 0,
        ];

        $transaction = $this->transactionUtil->createSellTransaction(
            $business->id,
            $data,
            ['total_before_tax' => $total, 'tax' => 0],
            $business->owner_id,
            false
        );
        $this->transactionUtil->createOrUpdateSellLines($transaction, $products, $location->id, false, null, [], false);

        foreach ($products as $product) {
            if ($product['enable_stock']) {
                $this->productUtil->decreaseProductQuantity($product['product_id'], $product['variation_id'], $location->id, $product['quantity']);
            }
        }

        $transaction->load('sell_lines', 'contact');
        $this->transactionUtil->mapPurchaseSell([
            'id' => $business->id,
            'accounting_method' => $business->accounting_method,
            'location_id' => $location->id,
        ], $transaction->sell_lines, 'purchase');

        $this->transactionUtil->createOrUpdatePaymentLines($transaction, [[
            'amount' => $total,
            'method' => 'bank_transfer',
            'note' => trim('Pago e-commerce aprobado. Pedido '.$order->order_number.'. '.($order->payment_reference ? 'Operación: '.$order->payment_reference : '')),
            'paid_on' => now()->toDateTimeString(),
        ]], $business->id, $business->owner_id, false);

        $transaction->payment_status = $this->transactionUtil->updatePaymentStatus($transaction->id, $transaction->final_total);
        $transaction->save();
        $this->notificationUtil->autoSendNotification($business->id, 'new_sale', $transaction, $contact);

        return $transaction;
    }
}
