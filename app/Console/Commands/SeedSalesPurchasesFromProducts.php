<?php

namespace App\Console\Commands;

use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\Contact;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionSellLine;
use App\Models\User;
use App\Utils\TransactionUtil;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeedSalesPurchasesFromProducts extends Command
{
    protected $signature = 'pos:seed-sales-purchases
                            {--business_id= : ID del negocio}
                            {--location_id= : ID de ubicación}
                            {--days=45 : Rango de días hacia atrás}
                            {--products=12 : Cantidad máxima de productos a usar}';

    protected $description = 'Inserta compras y ventas usando productos existentes y fechas diferentes';

    public function handle()
    {
        $business = $this->resolveBusiness();
        $location = $this->resolveLocation((int) $business->id);
        $user = User::where('business_id', $business->id)->orderBy('id')->first();

        if (! $user) {
            $this->error('No se encontró usuario para el negocio seleccionado.');
            return Command::FAILURE;
        }

        $supplier = Contact::where('business_id', $business->id)
            ->whereIn('type', ['supplier', 'both'])
            ->where('contact_status', 'active')
            ->orderBy('id')
            ->first();

        $customer = Contact::where('business_id', $business->id)
            ->whereIn('type', ['customer', 'both'])
            ->where('contact_status', 'active')
            ->orderBy('id')
            ->first();

        if (! $supplier) {
            $supplier = $this->createDefaultContact(
                (int) $business->id,
                (int) $user->id,
                'supplier',
                'Proveedor Demo'
            );
            $this->warn("No había proveedor activo. Se creó: {$supplier->name} (ID {$supplier->id}).");
        }

        if (! $customer) {
            $customer = $this->createDefaultContact(
                (int) $business->id,
                (int) $user->id,
                'customer',
                'Cliente Demo'
            );
            $this->warn("No había cliente activo. Se creó: {$customer->name} (ID {$customer->id}).");
        }

        $maxProducts = max((int) $this->option('products'), 1);
        $days = max((int) $this->option('days'), 7);

        $products = Product::where('business_id', $business->id)
            ->where('is_inactive', 0)
            ->where('not_for_selling', 0)
            ->with(['variations' => function ($q) {
                $q->orderBy('id');
            }])
            ->orderBy('id')
            ->limit($maxProducts)
            ->get()
            ->filter(function ($p) {
                return $p->variations->isNotEmpty();
            })
            ->values();

        if ($products->isEmpty()) {
            $this->error('No hay productos con variaciones para generar movimientos.');
            return Command::FAILURE;
        }

        $purchaseCount = 0;
        $sellCount = 0;
        $lineCount = 0;

        DB::transaction(function () use (
            $products,
            $business,
            $location,
            $user,
            $supplier,
            $customer,
            $days,
            &$purchaseCount,
            &$sellCount,
            &$lineCount
        ) {
            $transactionUtil = app(TransactionUtil::class);
            $businessForMapping = $business->toArray();
            $businessForMapping['location_id'] = (int) $location->id;

            foreach ($products as $index => $product) {
                $variation = $product->variations->first();
                $purchaseDate = Carbon::now()->subDays($days - (($index * 3) % max($days - 1, 1)))->startOfDay()->addHours(9);
                $sellDate = (clone $purchaseDate)->addDays(1)->addHours(2);

                $purchaseQty = 20 + (($index % 5) * 5);
                $sellQty = 5 + (($index % 4) * 2);

                $purchasePrice = (float) ($variation->default_purchase_price ?? 10);
                if ($purchasePrice <= 0) {
                    $purchasePrice = 10;
                }

                $sellPrice = $purchasePrice * 1.25;

                $purchaseTotal = $purchaseQty * $purchasePrice;
                $sellTotal = $sellQty * $sellPrice;

                $purchaseTx = Transaction::create([
                    'business_id' => $business->id,
                    'location_id' => $location->id,
                    'type' => 'purchase',
                    'status' => 'received',
                    'payment_status' => 'paid',
                    'contact_id' => $supplier->id,
                    'invoice_no' => 'PUR-AUTO-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                    'ref_no' => 'REF-PUR-'.now()->format('Ymd').'-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                    'transaction_date' => $purchaseDate,
                    'total_before_tax' => $purchaseTotal,
                    'tax_amount' => 0,
                    'discount_amount' => 0,
                    'shipping_charges' => 0,
                    'final_total' => $purchaseTotal,
                    'created_by' => $user->id,
                ]);

                $purchaseTx->purchase_lines()->create([
                    'product_id' => $product->id,
                    'variation_id' => $variation->id,
                    'quantity' => $purchaseQty,
                    'purchase_price' => $purchasePrice,
                    'purchase_price_inc_tax' => $purchasePrice,
                    'item_tax' => 0,
                    'tax_id' => null,
                    'created_at' => $purchaseDate,
                    'updated_at' => $purchaseDate,
                ]);

                $purchaseCount++;
                $lineCount++;

                $sellTx = Transaction::create([
                    'business_id' => $business->id,
                    'location_id' => $location->id,
                    'type' => 'sell',
                    'status' => 'final',
                    'payment_status' => 'paid',
                    'contact_id' => $customer->id,
                    'invoice_no' => 'SAL-AUTO-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                    'ref_no' => 'REF-SAL-'.now()->format('Ymd').'-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                    'transaction_date' => $sellDate,
                    'total_before_tax' => $sellTotal,
                    'tax_amount' => 0,
                    'discount_amount' => 0,
                    'shipping_charges' => 0,
                    'final_total' => $sellTotal,
                    'created_by' => $user->id,
                ]);

                $sellLine = $sellTx->sell_lines()->create([
                    'product_id' => $product->id,
                    'variation_id' => $variation->id,
                    'quantity' => $sellQty,
                    'unit_price' => $sellPrice,
                    'unit_price_before_discount' => $sellPrice,
                    'unit_price_inc_tax' => $sellPrice,
                    'item_tax' => 0,
                    'tax_id' => null,
                    'created_at' => $sellDate,
                    'updated_at' => $sellDate,
                ]);

                $transactionUtil->mapPurchaseSell(
                    $businessForMapping,
                    collect([$sellLine]),
                    'purchase',
                    false
                );

                $sellCount++;
                $lineCount++;
            }
        });

        $this->info("Listo: {$purchaseCount} compras y {$sellCount} ventas insertadas.");
        $this->info("Total de líneas insertadas: {$lineCount}.");
        $this->info("Fechas usadas: rango de los últimos {$days} días, con fechas distintas por producto.");

        return Command::SUCCESS;
    }

    private function resolveBusiness(): Business
    {
        $businessId = $this->option('business_id');

        if (! empty($businessId)) {
            $business = Business::find($businessId);
            if ($business) {
                return $business;
            }
            $this->warn("No existe business_id={$businessId}, se usará el primero disponible.");
        }

        return Business::orderBy('id')->firstOrFail();
    }

    private function resolveLocation(int $businessId): BusinessLocation
    {
        $locationId = $this->option('location_id');

        if (! empty($locationId)) {
            $location = BusinessLocation::where('business_id', $businessId)
                ->where('id', $locationId)
                ->first();
            if ($location) {
                return $location;
            }
            $this->warn("No existe location_id={$locationId} para el negocio {$businessId}, se usará la primera ubicación.");
        }

        return BusinessLocation::where('business_id', $businessId)
            ->orderBy('id')
            ->firstOrFail();
    }

    private function createDefaultContact(int $businessId, int $createdBy, string $type, string $name): Contact
    {
        $prefix = $type === 'supplier' ? 'SUP' : 'CUST';
        $contactCode = $prefix.'-AUTO-'.str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT);

        return Contact::create([
            'business_id' => $businessId,
            'type' => $type,
            'name' => $name,
            'contact_id' => $contactCode,
            'contact_status' => 'active',
            'created_by' => $createdBy,
        ]);
    }
}
