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
use Modules\Ecommerce\Utils\EcommerceUtil;

class EcommerceOrderWorkflow
{
    public function __construct(
        protected EcommerceUtil $ecommerceUtil,
        protected TransactionUtil $transactionUtil,
        protected ProductUtil $productUtil,
        protected NotificationUtil $notificationUtil
    ) {
    }

    public function reservedQuantity(int $variationId, int $locationId, ?int $exceptOrderId = null): float
    {
        return (float) EcommerceInventoryReservation::query()
            ->whereHas('order', fn ($query) => $query->whereNotIn('status', ['cancelled', 'expired']))
            ->where('variation_id', $variationId)
            ->where('location_id', $locationId)
            ->where('status', 'active')
            ->where(function ($query) {
                $query->where('expires_at', '>', now())
                    ->orWhereHas('order', fn ($orderQuery) => $orderQuery->where('status', 'payment_review'));
            })
            ->when($exceptOrderId, fn ($query) => $query->where('ecommerce_order_id', '!=', $exceptOrderId))
            ->sum('quantity');
    }

    public function createPendingOrder(
        Business $business,
        BusinessLocation $location,
        array $settings,
        array $validated,
        array $cart,
        array $summary,
        Contact $contact
    ): EcommerceOrder {
        return DB::transaction(function () use ($business, $location, $settings, $validated, $cart, $summary, $contact) {
            $expiresAt = now()->addHours(24);
            $this->releaseExpiredReservations($business->id, $location->id);

            foreach ($cart as $item) {
                $variation = $this->lockVariationStock($business->id, $location->id, (int) $item['variation_id']);
                $this->assertReservable($business, $variation, $location->id, (float) $item['quantity']);
            }

            $order = EcommerceOrder::create([
                'business_id' => $business->id,
                'location_id' => $location->id,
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

            foreach ($cart as $item) {
                EcommerceInventoryReservation::create([
                    'ecommerce_order_id' => $order->id,
                    'business_id' => $business->id,
                    'location_id' => $location->id,
                    'product_id' => (int) $item['product_id'],
                    'variation_id' => (int) $item['variation_id'],
                    'quantity' => (float) $item['quantity'],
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
            $location = BusinessLocation::where('business_id', $business->id)->findOrFail($order->location_id);
            $contact = Contact::where('business_id', $business->id)->findOrFail($order->contact_id);
            $reservations = $order->reservations()->where('status', 'active')->lockForUpdate()->get();

            if ($reservations->isEmpty()) {
                throw ValidationException::withMessages(['stock' => 'La reserva de este pedido ya no está activa.']);
            }

            foreach ($reservations as $reservation) {
                $variation = $this->lockVariationStock($business->id, $location->id, (int) $reservation->variation_id);
                $physical = (float) $variation->variation_location_details->sum('qty_available');
                if (! $this->ecommerceUtil->allowsOverselling($business) && ! empty($variation->product->enable_stock) && $physical < (float) $reservation->quantity) {
                    throw ValidationException::withMessages(['stock' => "Stock físico insuficiente para {$variation->product->name}."]);
                }
            }

            $transaction = $this->createLinkedSale($business, $location, $order, $contact);

            $reservations->each(function ($reservation) {
                $reservation->status = 'converted';
                $reservation->converted_at = now();
                $reservation->save();
            });

            $order->transaction_id = $transaction->id;
            $order->status = 'confirmed';
            $order->payment_status = 'paid';
            $order->payment_reviewed_at = now();
            $order->payment_reviewed_by = $reviewerId;
            $order->payment_rejection_reason = null;
            $order->confirmed_at = now();
            $order->status_updated_by = $reviewerId;
            $order->save();

            return $order->fresh(['transaction', 'reservations']);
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

    private function lockVariationStock(int $businessId, int $locationId, int $variationId): Variation
    {
        VariationLocationDetails::where('variation_id', $variationId)
            ->where('location_id', $locationId)
            ->lockForUpdate()
            ->get();

        return Variation::whereKey($variationId)
            ->whereHas('product', fn ($query) => $query->where('business_id', $businessId))
            ->with(['product', 'variation_location_details' => fn ($query) => $query->where('location_id', $locationId)])
            ->firstOrFail();
    }

    private function assertReservable(Business $business, Variation $variation, int $locationId, float $requested): void
    {
        if ($this->ecommerceUtil->allowsOverselling($business) || empty($variation->product->enable_stock)) {
            return;
        }

        $physical = (float) $variation->variation_location_details->sum('qty_available');
        $reserved = (float) EcommerceInventoryReservation::query()
            ->where('variation_id', $variation->id)
            ->where('location_id', $locationId)
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->lockForUpdate()
            ->get()
            ->sum('quantity');
        $available = max(0, $physical - $reserved);

        if ($requested > $available) {
            throw ValidationException::withMessages([
                'quantity' => "Solo hay {$available} unidad(es) disponibles considerando los pedidos reservados.",
            ]);
        }
    }

    private function createLinkedSale(Business $business, BusinessLocation $location, EcommerceOrder $order, Contact $contact)
    {
        $items = $order->items ?? [];
        $variationIds = collect($items)->pluck('variation_id')->map(fn ($id) => (int) $id)->all();
        $variations = Variation::whereIn('id', $variationIds)->with('product')->get()->keyBy('id');
        $products = [];

        foreach ($items as $item) {
            $variation = $variations->get((int) $item['variation_id']);
            if (! $variation || ! $variation->product) {
                throw ValidationException::withMessages(['product' => 'Uno de los productos del pedido ya no existe.']);
            }

            $products[] = [
                'product_id' => $variation->product_id,
                'variation_id' => $variation->id,
                'quantity' => (float) $item['quantity'],
                'unit_price_before_discount' => (float) $item['price'],
                'unit_price' => (float) $item['price'],
                'unit_price_inc_tax' => (float) $item['price'],
                'item_tax' => 0,
                'tax_id' => null,
                'enable_stock' => (int) $variation->product->enable_stock,
                'product_type' => $variation->product->type,
                'combo' => [],
            ];
        }

        $data = [
            'location_id' => $location->id,
            'contact_id' => $contact->id,
            'final_total' => (float) $order->total,
            'status' => 'final',
            'transaction_date' => now(),
            'customer_group_id' => $contact->customer_group_id,
            'tax_rate_id' => null,
            'sale_note' => $order->notes,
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
            ['total_before_tax' => (float) $order->subtotal, 'tax' => 0],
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
            'amount' => (float) $order->total,
            'method' => 'bank_transfer',
            'note' => trim('Pago e-commerce aprobado. '.($order->payment_reference ? 'Operación: '.$order->payment_reference : '')),
            'paid_on' => now()->toDateTimeString(),
        ]], $business->id, $business->owner_id, false);

        $transaction->payment_status = $this->transactionUtil->updatePaymentStatus($transaction->id, $transaction->final_total);
        $transaction->save();
        $this->notificationUtil->autoSendNotification($business->id, 'new_sale', $transaction, $contact);

        return $transaction;
    }
}
