<?php

namespace App\Console\Commands;

use App\Models\Business;
use App\Models\Product;
use App\Models\PurchaseLine;
use App\Models\Transaction;
use App\Models\Variation;
use App\Utils\BusinessUtil;
use App\Utils\TransactionUtil;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NormalizeProductPricingAndAutoTransactions extends Command
{
    protected $signature = 'pos:normalize-auto-data
                            {--business_id= : ID del negocio}
                            {--multiplier=1.25 : Multiplicador venta sobre compra}
                            {--dry-run : Simular sin guardar}';

    protected $description = 'Lista productos y normaliza precios/operaciones auto para coherencia de stock';

    public function handle()
    {
        $businessId = $this->option('business_id');
        $multiplier = (float) $this->option('multiplier');
        $dryRun = (bool) $this->option('dry-run');

        if ($multiplier <= 0) {
            $this->error('El multiplicador debe ser mayor a 0.');
            return Command::FAILURE;
        }

        $productsQuery = Product::with('variations')
            ->orderBy('id');

        if (! empty($businessId)) {
            $productsQuery->where('business_id', $businessId);
        }

        $products = $productsQuery->get();
        $this->info('Productos encontrados: '.$products->count());
        foreach ($products as $p) {
            $v = $p->variations->first();
            $cp = $v ? $v->default_purchase_price : 'null';
            $sp = $v ? $v->default_sell_price : 'null';
            $this->line("{$p->id} | {$p->sku} | {$p->name} | compra={$cp} | venta={$sp}");
        }

        if ($dryRun) {
            $this->warn('Dry-run activo: no se aplicarán cambios.');
        }

        DB::transaction(function () use ($businessId, $multiplier, $dryRun) {
            $this->normalizeVariationPrices($businessId, $multiplier, $dryRun);
            $this->normalizeAutoTransactions($businessId, $multiplier, $dryRun);
            $this->rebuildPurchaseSellMapping($businessId, $dryRun);
        });

        $this->info('Proceso completado.');

        return Command::SUCCESS;
    }

    private function normalizeVariationPrices($businessId, float $multiplier, bool $dryRun): void
    {
        $updated = 0;
        Variation::query()
            ->when(! empty($businessId), function ($q) use ($businessId) {
                $q->whereHas('product', function ($qp) use ($businessId) {
                    $qp->where('business_id', $businessId);
                });
            })
            ->orderBy('id')
            ->chunk(500, function ($variations) use ($multiplier, $dryRun, &$updated) {
                foreach ($variations as $v) {
                    $cp = (float) $v->default_purchase_price;
                    if ($cp <= 0) {
                        continue;
                    }

                    $sp = round($cp * $multiplier, 4);
                    if (! $dryRun) {
                        $v->default_sell_price = $sp;
                        $v->sell_price_inc_tax = $sp;
                        $v->profit_percent = round(($multiplier - 1) * 100, 4);
                        $v->save();
                    }
                    $updated++;
                }
            });

        $this->info("Variaciones normalizadas: {$updated}");
    }

    private function normalizeAutoTransactions($businessId, float $multiplier, bool $dryRun): void
    {
        $updatedPurchaseLines = 0;
        $updatedSellLines = 0;

        $purchaseLines = PurchaseLine::query()
            ->join('transactions as t', 't.id', '=', 'purchase_lines.transaction_id')
            ->join('variations as v', 'v.id', '=', 'purchase_lines.variation_id')
            ->join('products as p', 'p.id', '=', 'v.product_id')
            ->when(! empty($businessId), function ($q) use ($businessId) {
                $q->where('p.business_id', $businessId);
            })
            ->where('t.invoice_no', 'like', 'PUR-AUTO-%')
            ->select('purchase_lines.*', 'v.default_purchase_price')
            ->get();

        foreach ($purchaseLines as $pl) {
            $qty = (float) $pl->quantity;
            if ($qty <= 0) {
                $qty = 10;
            }
            $price = (float) $pl->default_purchase_price;
            if ($price <= 0) {
                $price = (float) $pl->purchase_price;
            }
            if ($price <= 0) {
                $price = 1;
            }

            if (! $dryRun) {
                DB::table('purchase_lines')->where('id', $pl->id)->update([
                    'quantity' => $qty,
                    'purchase_price' => $price,
                    'purchase_price_inc_tax' => $price,
                    'item_tax' => 0,
                    'updated_at' => now(),
                ]);
            }
            $updatedPurchaseLines++;
        }

        $sellLines = DB::table('transaction_sell_lines as sl')
            ->join('transactions as t', 't.id', '=', 'sl.transaction_id')
            ->join('variations as v', 'v.id', '=', 'sl.variation_id')
            ->join('products as p', 'p.id', '=', 'v.product_id')
            ->when(! empty($businessId), function ($q) use ($businessId) {
                $q->where('p.business_id', $businessId);
            })
            ->where('t.invoice_no', 'like', 'SAL-AUTO-%')
            ->select('sl.*', 'v.default_purchase_price')
            ->get();

        foreach ($sellLines as $sl) {
            $qty = (float) $sl->quantity;
            if ($qty <= 0) {
                $qty = 3;
            }
            $price = (float) $sl->default_purchase_price;
            if ($price <= 0) {
                $price = (float) $sl->unit_price;
            }
            if ($price <= 0) {
                $price = 1;
            }
            $sp = round($price * $multiplier, 4);

            if (! $dryRun) {
                DB::table('transaction_sell_lines')->where('id', $sl->id)->update([
                    'quantity' => $qty,
                    'unit_price' => $sp,
                    'unit_price_before_discount' => $sp,
                    'unit_price_inc_tax' => $sp,
                    'item_tax' => 0,
                    'updated_at' => now(),
                ]);
            }
            $updatedSellLines++;
        }

        $this->info("Líneas de compra auto corregidas: {$updatedPurchaseLines}");
        $this->info("Líneas de venta auto corregidas: {$updatedSellLines}");
    }

    private function rebuildPurchaseSellMapping($businessId, bool $dryRun): void
    {
        if ($dryRun) {
            $this->warn('Dry-run: se omite recalcular mapeo compra-venta.');
            return;
        }

        DB::table('transaction_sell_lines_purchase_lines')->delete();
        PurchaseLine::whereNotNull('created_at')->update(['quantity_sold' => 0]);

        $businessUtil = app(BusinessUtil::class);
        $transactionUtil = app(TransactionUtil::class);

        $businesses = Business::query()
            ->when(! empty($businessId), function ($q) use ($businessId) {
                $q->where('id', $businessId);
            })
            ->get();

        foreach ($businesses as $business) {
            $transactions = Transaction::where('business_id', $business->id)
                ->with('sell_lines')
                ->where('type', 'sell')
                ->where('status', 'final')
                ->orderBy('created_at', 'asc')
                ->get();

            $posSettings = empty($business->pos_settings)
                ? $businessUtil->defaultPosSettings()
                : json_decode($business->pos_settings, true);

            foreach ($transactions as $transaction) {
                $businessFormatted = [
                    'id' => $business->id,
                    'accounting_method' => $business->accounting_method,
                    'location_id' => $transaction->location_id,
                    'pos_settings' => $posSettings,
                ];

                foreach ($transaction->sell_lines as $line) {
                    if (! empty($line->lot_no_line_id)) {
                        $transactionUtil->mapPurchaseSell($businessFormatted, [$line], 'purchase', false);
                    }
                }
                foreach ($transaction->sell_lines as $line) {
                    if (empty($line->lot_no_line_id)) {
                        $transactionUtil->mapPurchaseSell($businessFormatted, [$line], 'purchase', false);
                    }
                }
            }
        }

        $this->info('Mapeo compra-venta recalculado y stock sincronizado.');
    }
}

