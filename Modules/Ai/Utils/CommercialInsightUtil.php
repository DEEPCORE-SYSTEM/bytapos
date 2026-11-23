<?php

namespace Modules\Ai\Utils;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CommercialInsightUtil
{
    public function __construct(private readonly DemandForecastService $demandForecastService) {}

    public function buildSnapshot(int $businessId, array $filters = []): array
    {
        $historyDays = $this->clampInt($filters['history_days'] ?? 90, 28, 183);
        $forecastDays = $this->clampInt($filters['forecast_days'] ?? 30, 7, 90);
        $leadTimeDays = $this->clampInt($filters['lead_time_days'] ?? 14, 1, 90);
        $itemLimit = $this->clampInt($filters['limit'] ?? 12, 5, 25);

        $today = Carbon::today();
        $recentEnd = $today->copy()->subDay()->endOfDay();
        $recentStart = $recentEnd->copy()->subDays($historyDays - 1)->startOfDay();
        $previousEnd = $recentStart->copy()->subDay()->endOfDay();
        $previousStart = $previousEnd->copy()->subDays($historyDays - 1)->startOfDay();

        $salesCurrent = $this->getTransactionTotal($businessId, ['sell'], ['final'], $recentStart, $recentEnd);
        $salesReturnsCurrent = $this->getTransactionTotal($businessId, ['sell_return'], null, $recentStart, $recentEnd);
        $salesPrevious = $this->getTransactionTotal($businessId, ['sell'], ['final'], $previousStart, $previousEnd);
        $salesReturnsPrevious = $this->getTransactionTotal($businessId, ['sell_return'], null, $previousStart, $previousEnd);

        $purchasesCurrent = $this->getTransactionTotal($businessId, ['purchase'], ['received'], $recentStart, $recentEnd);
        $purchaseReturnsCurrent = $this->getTransactionTotal($businessId, ['purchase_return'], null, $recentStart, $recentEnd);
        $purchasesPrevious = $this->getTransactionTotal($businessId, ['purchase'], ['received'], $previousStart, $previousEnd);
        $purchaseReturnsPrevious = $this->getTransactionTotal($businessId, ['purchase_return'], null, $previousStart, $previousEnd);

        $salesNetCurrent = $salesCurrent - $salesReturnsCurrent;
        $salesNetPrevious = $salesPrevious - $salesReturnsPrevious;
        $purchaseNetCurrent = $purchasesCurrent - $purchaseReturnsCurrent;
        $purchaseNetPrevious = $purchasesPrevious - $purchaseReturnsPrevious;

        $items = $this->buildProductSignals($businessId, $forecastDays, $leadTimeDays, $recentStart, $recentEnd, $previousStart, $previousEnd);

        $criticalItems = $items
            ->filter(fn ($item) => $item['status'] === 'critical')
            ->sortByDesc('recommended_purchase_qty')
            ->take($itemLimit)
            ->values()
            ->all();

        $watchItems = $items
            ->filter(fn ($item) => $item['status'] === 'watch')
            ->sortByDesc('recommended_purchase_qty')
            ->take($itemLimit)
            ->values()
            ->all();

        $growthItems = $items
            ->filter(fn ($item) => $item['recent_qty'] > 0 && $item['trend_direction'] === 'up')
            ->sortByDesc('trend_percent')
            ->take($itemLimit)
            ->values()
            ->all();

        $slowMovers = $items
            ->filter(fn ($item) => $item['current_stock'] > 0 && $item['recent_qty'] <= 0.01)
            ->sortByDesc('current_stock')
            ->take($itemLimit)
            ->values()
            ->all();

        return [
            'filters' => [
                'history_days' => $historyDays,
                'forecast_days' => $forecastDays,
                'lead_time_days' => $leadTimeDays,
                'limit' => $itemLimit,
            ],
            'periods' => [
                'recent_start' => $recentStart,
                'recent_end' => $recentEnd,
                'previous_start' => $previousStart,
                'previous_end' => $previousEnd,
            ],
            'summary' => [
                'sales_net_current' => $salesNetCurrent,
                'sales_net_previous' => $salesNetPrevious,
                'sales_trend_percent' => $this->percentChange($salesNetCurrent, $salesNetPrevious),
                'purchase_net_current' => $purchaseNetCurrent,
                'purchase_net_previous' => $purchaseNetPrevious,
                'purchase_trend_percent' => $this->percentChange($purchaseNetCurrent, $purchaseNetPrevious),
                'forecast_units_total' => round($items->sum('forecast_qty'), 2),
                'forecast_mape_average' => $this->averageNullable($items->pluck('forecast_mape')->all()),
                'validated_forecasts_count' => $items->whereNotNull('forecast_mape')->count(),
                'recommended_purchase_total' => (int) round($items->sum('recommended_purchase_qty')),
                'critical_items_count' => $items->where('status', 'critical')->count(),
                'watch_items_count' => $items->where('status', 'watch')->count(),
            ],
            'critical_items' => $criticalItems,
            'watch_items' => $watchItems,
            'growth_items' => $growthItems,
            'slow_movers' => $slowMovers,
            'has_data' => $items->isNotEmpty() || abs($salesNetCurrent) > 0.01 || abs($purchaseNetCurrent) > 0.01,
        ];
    }

    private function buildProductSignals(
        int $businessId,
        int $forecastDays,
        int $leadTimeDays,
        Carbon $recentStart,
        Carbon $recentEnd,
        Carbon $previousStart,
        Carbon $previousEnd
    ): Collection {
        $salesRows = DB::table('transaction_sell_lines as tsl')
            ->join('transactions as t', 't.id', '=', 'tsl.transaction_id')
            ->join('products as p', 'p.id', '=', 'tsl.product_id')
            ->join('variations as v', 'v.id', '=', 'tsl.variation_id')
            ->leftJoin('product_variations as pv', 'pv.id', '=', 'v.product_variation_id')
            ->where('t.business_id', $businessId)
            ->where('t.type', 'sell')
            ->where('t.status', 'final')
            ->whereNull('tsl.parent_sell_line_id')
            ->where('p.enable_stock', 1)
            ->where(function ($query) use ($previousStart, $recentEnd) {
                $query->whereBetween('t.transaction_date', [$previousStart, $recentEnd]);
            })
            ->groupBy(
                'tsl.product_id',
                'tsl.variation_id',
                'p.name',
                'p.type',
                'p.sku',
                'v.sub_sku',
                'v.name',
                'pv.name'
            )
            ->select([
                'tsl.product_id',
                'tsl.variation_id',
                'p.name as product_name',
                'p.type as product_type',
                'p.sku as product_sku',
                'v.sub_sku',
                'v.name as variation_name',
                'pv.name as variation_group_name',
                DB::raw('SUM(CASE WHEN t.transaction_date BETWEEN ? AND ? THEN (COALESCE(tsl.quantity, 0) - COALESCE(tsl.quantity_returned, 0)) ELSE 0 END) as recent_qty'),
                DB::raw('SUM(CASE WHEN t.transaction_date BETWEEN ? AND ? THEN (COALESCE(tsl.quantity, 0) - COALESCE(tsl.quantity_returned, 0)) ELSE 0 END) as previous_qty'),
                DB::raw('SUM(CASE WHEN t.transaction_date BETWEEN ? AND ? THEN ((COALESCE(tsl.quantity, 0) - COALESCE(tsl.quantity_returned, 0)) * COALESCE(tsl.unit_price_inc_tax, 0)) ELSE 0 END) as recent_revenue'),
                DB::raw('MAX(t.transaction_date) as last_sale_at'),
            ])
            ->addBinding([
                $recentStart->format('Y-m-d H:i:s'), $recentEnd->format('Y-m-d H:i:s'),
                $previousStart->format('Y-m-d H:i:s'), $previousEnd->format('Y-m-d H:i:s'),
                $recentStart->format('Y-m-d H:i:s'), $recentEnd->format('Y-m-d H:i:s'),
            ], 'select')
            ->get();

        $dailySalesRows = DB::table('transaction_sell_lines as tsl')
            ->join('transactions as t', 't.id', '=', 'tsl.transaction_id')
            ->join('products as p', 'p.id', '=', 'tsl.product_id')
            ->where('t.business_id', $businessId)
            ->where('t.type', 'sell')
            ->where('t.status', 'final')
            ->whereNull('tsl.parent_sell_line_id')
            ->where('p.enable_stock', 1)
            ->whereBetween('t.transaction_date', [$previousStart, $recentEnd])
            ->groupBy('tsl.variation_id', DB::raw('DATE(t.transaction_date)'))
            ->select([
                'tsl.variation_id',
                DB::raw('DATE(t.transaction_date) as sale_date'),
                DB::raw('SUM(COALESCE(tsl.quantity, 0) - COALESCE(tsl.quantity_returned, 0)) as sold_qty'),
            ])
            ->orderBy('sale_date')
            ->get()
            ->groupBy(fn ($row) => (int) $row->variation_id)
            ->map(fn ($rows) => $rows->pluck('sold_qty', 'sale_date'));

        $stockRows = DB::table('variation_location_details as vld')
            ->join('variations as v', 'v.id', '=', 'vld.variation_id')
            ->join('products as p', 'p.id', '=', 'v.product_id')
            ->leftJoin('product_variations as pv', 'pv.id', '=', 'v.product_variation_id')
            ->where('p.business_id', $businessId)
            ->where('p.enable_stock', 1)
            ->where('p.is_inactive', 0)
            ->groupBy(
                'p.id',
                'v.id',
                'p.name',
                'p.type',
                'p.sku',
                'v.sub_sku',
                'v.name',
                'pv.name'
            )
            ->select([
                'p.id as product_id',
                'v.id as variation_id',
                'p.name as product_name',
                'p.type as product_type',
                'p.sku as product_sku',
                'v.sub_sku',
                'v.name as variation_name',
                'pv.name as variation_group_name',
                DB::raw('SUM(COALESCE(vld.qty_available, 0)) as current_stock'),
            ])
            ->get();

        $items = collect();

        foreach ($stockRows as $row) {
            $items->put((int) $row->variation_id, [
                'variation_id' => (int) $row->variation_id,
                'product_id' => (int) $row->product_id,
                'label' => $this->buildProductLabel($row),
                'sku' => $row->sub_sku ?: $row->product_sku,
                'current_stock' => (float) $row->current_stock,
                'recent_qty' => 0.0,
                'previous_qty' => 0.0,
                'recent_revenue' => 0.0,
                'last_sale_at' => null,
            ]);
        }

        foreach ($salesRows as $row) {
            $key = (int) $row->variation_id;
            $item = $items->get($key, [
                'variation_id' => $key,
                'product_id' => (int) $row->product_id,
                'label' => $this->buildProductLabel($row),
                'sku' => $row->sub_sku ?: $row->product_sku,
                'current_stock' => 0.0,
            ]);

            $item['recent_qty'] = round((float) $row->recent_qty, 2);
            $item['previous_qty'] = round((float) $row->previous_qty, 2);
            $item['recent_revenue'] = round((float) $row->recent_revenue, 2);
            $item['last_sale_at'] = $row->last_sale_at;
            $items->put($key, $item);
        }

        $seriesStart = $previousStart->copy()->startOfDay();
        $seriesEnd = $recentEnd->copy()->startOfDay();

        return $items
            ->map(function (array $item) use ($forecastDays, $leadTimeDays, $dailySalesRows, $seriesStart, $seriesEnd) {
                $recentQty = (float) ($item['recent_qty'] ?? 0);
                $previousQty = (float) ($item['previous_qty'] ?? 0);
                $currentStock = max(0, (float) ($item['current_stock'] ?? 0));

                $salesByDate = $dailySalesRows->get((int) $item['variation_id'], collect());
                $dailySeries = [];
                for ($date = $seriesStart->copy(); $date->lte($seriesEnd); $date->addDay()) {
                    $dailySeries[] = max(0.0, (float) $salesByDate->get($date->format('Y-m-d'), 0));
                }

                $prediction = $this->demandForecastService->forecast($dailySeries, $forecastDays, $leadTimeDays);
                $historyDays = max(1, (int) floor(count($dailySeries) / 2));
                $recentDaily = $recentQty / $historyDays;
                $previousDaily = $previousQty / $historyDays;
                $weightedDaily = ($recentDaily * 0.7) + ($previousDaily * 0.3);

                if ($recentQty > $previousQty + 0.01) {
                    $trendDirection = 'up';
                } elseif ($previousQty > $recentQty + 0.01) {
                    $trendDirection = 'down';
                } else {
                    $trendDirection = 'flat';
                }

                $trendPercent = $this->percentChange($recentQty, $previousQty);
                $forecastQty = (float) $prediction['forecast_total'];
                $predictedDaily = $forecastDays > 0 ? $forecastQty / $forecastDays : 0.0;
                $stockCoverDays = $predictedDaily > 0 ? round($currentStock / $predictedDaily, 1) : null;
                $reorderTarget = (float) $prediction['lead_time_demand'] + (float) $prediction['safety_stock'];
                $recommendedPurchaseQty = (int) max(0, ceil($reorderTarget - $currentStock));

                $status = 'healthy';
                if ($recommendedPurchaseQty > 0 && $stockCoverDays !== null && $stockCoverDays <= 7) {
                    $status = 'critical';
                } elseif ($recommendedPurchaseQty > 0) {
                    $status = 'watch';
                } elseif ($currentStock > 0 && $recentQty <= 0.01) {
                    $status = 'slow';
                }

                $item['recent_daily_avg'] = round($recentDaily, 2);
                $item['previous_daily_avg'] = round($previousDaily, 2);
                $item['weighted_daily_avg'] = round($weightedDaily, 2);
                $item['forecast_qty'] = $forecastQty;
                $item['forecast_lower'] = $prediction['forecast_lower'];
                $item['forecast_upper'] = $prediction['forecast_upper'];
                $item['forecast_method'] = $prediction['method'];
                $item['forecast_mae'] = $prediction['mae'];
                $item['forecast_mape'] = $prediction['mape'];
                $item['forecast_rmse'] = $prediction['rmse'];
                $item['forecast_confidence'] = $prediction['confidence'];
                $item['safety_stock'] = $prediction['safety_stock'];
                $item['lead_time_demand'] = $prediction['lead_time_demand'];
                $item['stock_cover_days'] = $stockCoverDays;
                $item['recommended_purchase_qty'] = $recommendedPurchaseQty;
                $item['trend_direction'] = $trendDirection;
                $item['trend_percent'] = $trendPercent;
                $item['status'] = $status;

                return $item;
            })
            ->filter(function (array $item) {
                return $item['recent_qty'] > 0
                    || $item['previous_qty'] > 0
                    || $item['current_stock'] > 0;
            })
            ->sortByDesc(function (array $item) {
                return ($item['recommended_purchase_qty'] * 1000) + $item['forecast_qty'];
            })
            ->values();
    }

    private function getTransactionTotal(
        int $businessId,
        array $types,
        ?array $statuses,
        Carbon $start,
        Carbon $end
    ): float {
        $query = DB::table('transactions')
            ->where('business_id', $businessId)
            ->whereIn('type', $types)
            ->whereBetween('transaction_date', [$start, $end]);

        if (! empty($statuses)) {
            $query->whereIn('status', $statuses);
        }

        return (float) $query->sum('final_total');
    }

    private function buildProductLabel(object $row): string
    {
        $label = trim((string) $row->product_name);

        if (($row->product_type ?? '') === 'variable') {
            $segments = array_filter([
                trim((string) ($row->variation_group_name ?? '')),
                trim((string) ($row->variation_name ?? '')),
            ]);

            if (! empty($segments)) {
                $label .= ' - '.implode(' - ', $segments);
            }
        }

        return $label;
    }

    private function percentChange(float $current, float $previous): ?float
    {
        if (abs($previous) < 0.0001) {
            return $current > 0.0001 ? 100.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    private function clampInt($value, int $min, int $max): int
    {
        return max($min, min($max, (int) $value));
    }

    private function averageNullable(array $values): ?float
    {
        $valid = array_values(array_filter($values, static fn ($value) => $value !== null));

        return $valid === [] ? null : round(array_sum($valid) / count($valid), 1);
    }
}
