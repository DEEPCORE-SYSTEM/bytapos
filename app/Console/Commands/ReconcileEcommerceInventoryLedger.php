<?php

namespace App\Console\Commands;

use App\Models\Business;
use App\Models\PurchaseLine;
use App\Models\Transaction;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReconcileEcommerceInventoryLedger extends Command
{
    protected $signature = 'ecommerce:reconcile-inventory-ledger
                            {--business_id= : Negocio que se revisará}
                            {--location_id= : Ubicación que se revisará}
                            {--apply : Registrar el stock inicial faltante}';

    protected $description = 'Respalda stock visible huérfano con líneas de stock inicial sin cambiar la cantidad disponible';

    public function handle(): int
    {
        $businessId = (int) ($this->option('business_id') ?: 0);
        $locationId = (int) ($this->option('location_id') ?: 0);

        $rows = DB::table('variation_location_details as vld')
            ->join('variations as v', 'v.id', '=', 'vld.variation_id')
            ->join('products as p', 'p.id', '=', 'v.product_id')
            ->join('business_locations as bl', 'bl.id', '=', 'vld.location_id')
            ->where('p.enable_stock', 1)
            ->where('vld.qty_available', '>', 0)
            ->when($businessId, fn ($query) => $query->where('p.business_id', $businessId))
            ->when($locationId, fn ($query) => $query->where('vld.location_id', $locationId))
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')
                    ->from('purchase_lines as pl')
                    ->join('transactions as t', 't.id', '=', 'pl.transaction_id')
                    ->whereColumn('pl.variation_id', 'vld.variation_id')
                    ->whereColumn('t.location_id', 'vld.location_id')
                    ->whereColumn('t.business_id', 'p.business_id')
                    ->whereIn('t.type', ['purchase', 'purchase_transfer', 'opening_stock', 'production_purchase'])
                    ->where('t.status', 'received');
            })
            ->select([
                'p.business_id', 'vld.location_id', 'p.id as product_id', 'p.name as product_name',
                'p.sku', 'v.id as variation_id', 'vld.qty_available', 'v.default_purchase_price',
                'v.dpp_inc_tax', 'vld.created_at as stock_created_at',
            ])
            ->orderBy('p.business_id')
            ->orderBy('vld.location_id')
            ->orderBy('p.id')
            ->get();

        $this->info('Variaciones con stock visible sin respaldo contable: '.$rows->count());
        if ($rows->isEmpty()) {
            return self::SUCCESS;
        }

        $this->table(['SKU', 'Producto', 'Ubicación', 'Cantidad'], $rows->map(fn ($row) => [
            $row->sku,
            $row->product_name,
            $row->location_id,
            number_format((float) $row->qty_available, 4, '.', ''),
        ])->all());

        if (! $this->option('apply')) {
            $this->warn('Simulación: no se modificó la base de datos. Usa --apply para registrar estos saldos.');
            return self::SUCCESS;
        }

        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                $stillOrphan = ! PurchaseLine::query()
                    ->join('transactions as t', 't.id', '=', 'purchase_lines.transaction_id')
                    ->where('purchase_lines.variation_id', $row->variation_id)
                    ->where('t.business_id', $row->business_id)
                    ->where('t.location_id', $row->location_id)
                    ->whereIn('t.type', ['purchase', 'purchase_transfer', 'opening_stock', 'production_purchase'])
                    ->where('t.status', 'received')
                    ->lockForUpdate()
                    ->exists();

                if (! $stillOrphan) {
                    continue;
                }

                DB::table('variation_location_details')
                    ->where('variation_id', $row->variation_id)
                    ->where('location_id', $row->location_id)
                    ->lockForUpdate()
                    ->first();

                $business = Business::findOrFail($row->business_id);
                $quantity = (float) $row->qty_available;
                $purchasePrice = (float) $row->default_purchase_price;
                $purchasePriceIncTax = (float) ($row->dpp_inc_tax ?: $purchasePrice);
                $lineTotal = $quantity * $purchasePriceIncTax;

                $transaction = Transaction::firstOrCreate([
                    'type' => 'opening_stock',
                    'business_id' => $row->business_id,
                    'location_id' => $row->location_id,
                    'opening_stock_product_id' => $row->product_id,
                ], [
                    'status' => 'received',
                    'transaction_date' => $business->start_date ?: ($row->stock_created_at ?: now()),
                    'total_before_tax' => 0,
                    'final_total' => 0,
                    'payment_status' => 'paid',
                    'created_by' => $business->owner_id,
                ]);

                $transaction->purchase_lines()->create([
                    'product_id' => $row->product_id,
                    'variation_id' => $row->variation_id,
                    'quantity' => $quantity,
                    'pp_without_discount' => $purchasePrice,
                    'purchase_price' => $purchasePrice,
                    'purchase_price_inc_tax' => $purchasePriceIncTax,
                    'item_tax' => max(0, $purchasePriceIncTax - $purchasePrice),
                    'tax_id' => null,
                ]);

                $transaction->increment('total_before_tax', $lineTotal);
                $transaction->increment('final_total', $lineTotal);
            }
        });

        $this->info('Reconciliación completada. Las cantidades visibles no fueron modificadas.');

        return self::SUCCESS;
    }
}
