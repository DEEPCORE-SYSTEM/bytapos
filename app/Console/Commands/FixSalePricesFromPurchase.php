<?php

namespace App\Console\Commands;

use App\Models\Variation;
use Illuminate\Support\Facades\DB;
use Illuminate\Console\Command;

class FixSalePricesFromPurchase extends Command
{
    protected $signature = 'pos:fix-sale-prices
                            {--multiplier=1.25 : Multiplicador sobre precio de compra}
                            {--source=last_purchase : Fuente: last_purchase o default_purchase}
                            {--business_id= : Filtrar por negocio}
                            {--dry-run : Solo muestra cambios sin guardar}';

    protected $description = 'Corrige precios de venta para que sean un porcentaje sobre el precio de compra';

    public function handle()
    {
        $multiplier = (float) $this->option('multiplier');
        if ($multiplier <= 0) {
            $this->error('El multiplicador debe ser mayor a 0.');
            return Command::FAILURE;
        }

        $source = (string) $this->option('source');
        if (! in_array($source, ['last_purchase', 'default_purchase'], true)) {
            $this->error("Fuente inválida: {$source}. Usa last_purchase o default_purchase.");
            return Command::FAILURE;
        }

        $businessId = $this->option('business_id');
        $dryRun = (bool) $this->option('dry-run');
        $updated = 0;
        $skipped = 0;

        if ($source === 'default_purchase') {
            Variation::query()
                ->when(! empty($businessId), function ($q) use ($businessId) {
                    $q->whereHas('product', function ($qp) use ($businessId) {
                        $qp->where('business_id', $businessId);
                    });
                })
                ->orderBy('id')
                ->chunk(500, function ($variations) use ($multiplier, $dryRun, &$updated, &$skipped) {
                    foreach ($variations as $variation) {
                        $purchase = (float) $variation->default_purchase_price;
                        if ($purchase <= 0) {
                            $skipped++;
                            continue;
                        }

                        $sell = round($purchase * $multiplier, 4);
                        $profitPercent = round(($multiplier - 1) * 100, 4);

                        if ($dryRun) {
                            $this->line("ID {$variation->id}: compra={$purchase} -> venta={$sell}");
                            $updated++;
                            continue;
                        }

                        $variation->default_sell_price = $sell;
                        $variation->sell_price_inc_tax = $sell;
                        $variation->profit_percent = $profitPercent;
                        $variation->save();
                        $updated++;
                    }
                });
        } else {
            $latestPurchasePerVariation = DB::table('purchase_lines as pl')
                ->join('transactions as t', 't.id', '=', 'pl.transaction_id')
                ->join('variations as v', 'v.id', '=', 'pl.variation_id')
                ->join('products as p', 'p.id', '=', 'v.product_id')
                ->whereIn('t.type', ['purchase', 'opening_stock', 'purchase_transfer', 'production_purchase'])
                ->where('t.status', 'received')
                ->when(! empty($businessId), function ($q) use ($businessId) {
                    $q->where('p.business_id', $businessId);
                })
                ->select(
                    'pl.variation_id',
                    DB::raw('MAX(pl.id) as latest_pl_id')
                )
                ->groupBy('pl.variation_id')
                ->get();

            $variationToPurchase = [];
            foreach ($latestPurchasePerVariation as $row) {
                $purchaseLine = DB::table('purchase_lines')
                    ->where('id', $row->latest_pl_id)
                    ->first(['variation_id', 'purchase_price', 'purchase_price_inc_tax']);

                if (! empty($purchaseLine)) {
                    $price = (float) $purchaseLine->purchase_price_inc_tax;
                    if ($price <= 0) {
                        $price = (float) $purchaseLine->purchase_price;
                    }
                    if ($price > 0) {
                        $variationToPurchase[(int) $purchaseLine->variation_id] = $price;
                    }
                }
            }

            Variation::query()
                ->when(! empty($businessId), function ($q) use ($businessId) {
                    $q->whereHas('product', function ($qp) use ($businessId) {
                        $qp->where('business_id', $businessId);
                    });
                })
                ->orderBy('id')
                ->chunk(500, function ($variations) use ($variationToPurchase, $multiplier, $dryRun, &$updated, &$skipped) {
                    foreach ($variations as $variation) {
                        if (! isset($variationToPurchase[$variation->id])) {
                            $skipped++;
                            continue;
                        }

                        $purchase = (float) $variationToPurchase[$variation->id];
                        $sell = round($purchase * $multiplier, 4);
                        $profitPercent = round(($multiplier - 1) * 100, 4);

                        if ($dryRun) {
                            $this->line("ID {$variation->id}: compra_real={$purchase} -> venta={$sell}");
                            $updated++;
                            continue;
                        }

                        $variation->default_purchase_price = $purchase;
                        $variation->dpp_inc_tax = $purchase;
                        $variation->default_sell_price = $sell;
                        $variation->sell_price_inc_tax = $sell;
                        $variation->profit_percent = $profitPercent;
                        $variation->save();
                        $updated++;
                    }
                });
        }

        if ($dryRun) {
            $this->info("Simulación completada (fuente: {$source}). Variaciones que se actualizarían: {$updated}. Omitidas: {$skipped}.");
        } else {
            $this->info("Corrección completada (fuente: {$source}). Variaciones actualizadas: {$updated}. Omitidas: {$skipped}.");
        }

        return Command::SUCCESS;
    }
}
