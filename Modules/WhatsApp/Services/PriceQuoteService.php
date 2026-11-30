<?php

namespace Modules\WhatsApp\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\WhatsApp\Entities\WhatsAppConnection;

/**
 * Consultas controladas de precios vigentes del POS para UNA conexión
 * (negocio + sucursal). Reglas:
 *  - Solo productos activos, a la venta y asignados a la sucursal de la conexión.
 *  - Solo listas de precios autorizadas como públicas en la conexión.
 *    "default" = precio regular de la sucursal (grupo por defecto de la
 *    sucursal si existe, como en el POS; si no, el precio de venta de la variante).
 *  - Descuentos activos de la sucursal con las mismas reglas que ProductUtil::getProductDiscount.
 *  - Nunca se leen costos, márgenes ni stock (agregado o no).
 */
class PriceQuoteService
{
    /**
     * @param  list<string>  $terms
     * @return array{status: 'ok'|'partial'|'none'|'too_many', options: list<array>}
     */
    public function search(WhatsAppConnection $connection, array $terms, ?int $max = null): array
    {
        $terms = $this->cleanTerms($terms);
        if (empty($terms) || empty($connection->location_id)) {
            return ['status' => 'none', 'options' => []];
        }

        $max = max(1, $max ?? (int) config('whatsapp.quote.max_options', 6));

        // 1. Código exacto (SKU del producto o de la variante).
        foreach ($terms as $term) {
            $rows = $this->baseQuery($connection)
                ->where(fn ($w) => $w->where('p.sku', $term)->orWhere('v.sub_sku', $term))
                ->limit($max + 1)->get();
            if ($rows->isNotEmpty() && $rows->count() <= $max) {
                return ['status' => 'ok', 'options' => $this->priceRows($connection, $rows)];
            }
        }

        // 2. Todos los términos deben aparecer.
        $rows = $this->matchTerms($connection, $terms, $max + 1);
        if ($rows->count() > $max) {
            return ['status' => 'too_many', 'options' => []];
        }
        if ($rows->isNotEmpty()) {
            return ['status' => 'ok', 'options' => $this->priceRows($connection, $rows)];
        }

        // 3. Coincidencia parcial (falta un término): se presenta como sugerencia,
        //    nunca como respuesta segura.
        if (count($terms) >= 2) {
            $found = collect();
            foreach (array_keys($terms) as $skip) {
                $subset = array_values(array_diff_key($terms, [$skip => true]));
                $found = $found->merge($this->matchTerms($connection, $subset, $max + 1));
                if ($found->unique('variation_id')->count() > $max) {
                    return ['status' => 'too_many', 'options' => []];
                }
            }
            $found = $found->unique('variation_id')->values();
            if ($found->isNotEmpty()) {
                return ['status' => 'partial', 'options' => $this->priceRows($connection, $found)];
            }
        }

        return ['status' => 'none', 'options' => []];
    }

    /**
     * Vuelve a cotizar opciones mostradas antes (precios frescos, mismas reglas).
     *
     * @param  list<int>  $variationIds
     */
    public function quoteVariations(WhatsAppConnection $connection, array $variationIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $variationIds)));
        if (empty($ids)) {
            return [];
        }

        $rows = $this->baseQuery($connection)->whereIn('v.id', $ids)->get();

        // Conserva el orden pedido.
        $rows = $rows->sortBy(fn ($r) => array_search((int) $r->variation_id, $ids, true))->values();

        return $this->priceRows($connection, $rows);
    }

    /** Listas de precios autorizables para el formulario de administración. */
    public function availablePriceGroups(int $businessId)
    {
        return DB::table('selling_price_groups')
            ->where('business_id', $businessId)
            ->when(Schema::hasColumn('selling_price_groups', 'is_active'), fn ($q) => $q->where('is_active', 1))
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'name', 'description']);
    }

    public function currency(int $businessId): array
    {
        $row = DB::table('business as b')
            ->leftJoin('currencies as c', 'c.id', '=', 'b.currency_id')
            ->where('b.id', $businessId)
            ->first(['c.symbol', 'c.thousand_separator', 'c.decimal_separator', 'b.currency_symbol_placement']);

        return [
            'symbol' => $row->symbol ?? '',
            'thousand' => $row->thousand_separator ?? ',',
            'decimal' => $row->decimal_separator ?? '.',
            'placement' => $row->currency_symbol_placement ?? 'before',
        ];
    }

    /** @return list<string> */
    private function cleanTerms(array $terms): array
    {
        $limit = (int) config('whatsapp.quote.max_search_terms', 6);

        return array_slice(array_values(array_unique(array_filter(
            array_map(fn ($t) => mb_substr(trim((string) $t), 0, 60), $terms),
            fn ($t) => mb_strlen($t) >= 2
        ))), 0, $limit);
    }

    private function baseQuery(WhatsAppConnection $connection)
    {
        $locationId = (int) $connection->location_id;

        return DB::table('variations as v')
            ->join('products as p', 'p.id', '=', 'v.product_id')
            ->leftJoin('product_variations as pv', 'pv.id', '=', 'v.product_variation_id')
            ->join('product_locations as pl', function ($join) use ($locationId) {
                $join->on('pl.product_id', '=', 'p.id')->where('pl.location_id', '=', $locationId);
            })
            ->where('p.business_id', (int) $connection->business_id)
            ->where('p.is_inactive', 0)
            ->where('p.not_for_selling', 0)
            ->whereIn('p.type', ['single', 'variable', 'combo'])
            ->whereNull('v.deleted_at')
            ->orderBy('p.name')->orderBy('v.id')
            ->select([
                'v.id as variation_id', 'v.name as variation_name', 'v.sub_sku', 'v.sell_price_inc_tax',
                'p.id as product_id', 'p.name as product_name', 'p.sku', 'p.type', 'p.brand_id', 'p.category_id',
                'pv.name as variation_group_name', 'pv.is_dummy',
            ]);
    }

    private function matchTerms(WhatsAppConnection $connection, array $terms, int $limit)
    {
        $query = $this->baseQuery($connection);
        foreach ($terms as $term) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
            $query->where(function ($w) use ($like) {
                $w->where('p.name', 'like', $like)
                    ->orWhere('p.sku', 'like', $like)
                    ->orWhere('v.sub_sku', 'like', $like)
                    ->orWhere('v.name', 'like', $like);
            });
        }

        return $query->limit($limit)->get();
    }

    private function priceRows(WhatsAppConnection $connection, $rows): array
    {
        if ($rows->isEmpty()) {
            return [];
        }

        $businessId = (int) $connection->business_id;
        $authorized = $connection->authorizedPriceLists();
        $activeGroups = $this->availablePriceGroups($businessId)->keyBy('id');

        $locationGroupId = DB::table('business_locations')
            ->where('business_id', $businessId)
            ->where('id', (int) $connection->location_id)
            ->value('selling_price_group_id');
        $locationGroupId = $locationGroupId && $activeGroups->has((int) $locationGroupId) ? (int) $locationGroupId : null;

        $groupIds = collect($authorized)->filter(fn ($v) => $v !== 'default')->map(fn ($v) => (int) $v)
            ->filter(fn ($id) => $activeGroups->has($id))->values()->all();

        $lookupGroups = array_values(array_unique(array_filter(array_merge($groupIds, [$locationGroupId]))));
        $groupPrices = [];
        if (! empty($lookupGroups)) {
            DB::table('variation_group_prices')
                ->whereIn('variation_id', $rows->pluck('variation_id')->all())
                ->whereIn('price_group_id', $lookupGroups)
                ->get(['variation_id', 'price_group_id', 'price_inc_tax'])
                ->each(function ($gp) use (&$groupPrices) {
                    $groupPrices[(int) $gp->variation_id][(int) $gp->price_group_id] = (float) $gp->price_inc_tax;
                });
        }

        $options = [];
        foreach ($rows as $row) {
            $prices = [];

            if (in_array('default', $authorized, true)) {
                $usesLocationGroup = $locationGroupId && isset($groupPrices[$row->variation_id][$locationGroupId]);
                $amount = $usesLocationGroup ? $groupPrices[$row->variation_id][$locationGroupId] : (float) $row->sell_price_inc_tax;
                if ($amount > 0) {
                    $prices[] = $this->priceEntry($connection, $row, 'default', __('whatsapp::lang.regular_price'), null, $amount, $usesLocationGroup ? $locationGroupId : null);
                }
            }

            foreach ($groupIds as $groupId) {
                $amount = $groupPrices[$row->variation_id][$groupId] ?? null;
                if ($amount === null || $amount <= 0) {
                    continue;
                }
                $group = $activeGroups->get($groupId);
                $conditions = trim(strip_tags((string) ($group->description ?? '')));
                $prices[] = $this->priceEntry($connection, $row, (string) $groupId, (string) $group->name, $conditions !== '' ? mb_substr($conditions, 0, 200) : null, $amount, $groupId);
            }

            $options[] = [
                'variation_id' => (int) $row->variation_id,
                'product_id' => (int) $row->product_id,
                'label' => $this->label($row),
                'sku' => $row->sub_sku ?: $row->sku,
                'prices' => $prices,
            ];
        }

        return $options;
    }

    private function priceEntry(WhatsAppConnection $connection, $row, string $list, string $label, ?string $conditions, float $amount, ?int $spg): array
    {
        $discount = $this->activeDiscount($connection, $row, $spg);
        $discountInfo = null;
        if ($discount) {
            $type = (string) $discount->discount_type;
            $value = (float) $discount->discount_amount;
            if ($value > 0 && in_array($type, ['percentage', 'fixed'], true)) {
                $discountInfo = [
                    'type' => $type,
                    'value' => $value,
                    // Solo se calcula el precio final para porcentajes; un monto
                    // fijo se informa tal como figura en el sistema.
                    'final' => $type === 'percentage' ? round($amount * (1 - min($value, 100) / 100), 4) : null,
                    'ends_at' => $discount->ends_at,
                ];
            }
        }

        return [
            'list' => $list,
            'label' => $label,
            'conditions' => $conditions,
            'amount' => round($amount, 4),
            'discount' => $discountInfo,
        ];
    }

    /** Misma selección que ProductUtil::getProductDiscount, sin depender de sesión. */
    private function activeDiscount(WhatsAppConnection $connection, $row, ?int $spg)
    {
        $now = now()->toDateTimeString();
        $hasSpg = Schema::hasColumn('discounts', 'spg');

        return DB::table('discounts as d')
            ->where('d.business_id', (int) $connection->business_id)
            ->where('d.location_id', (int) $connection->location_id)
            ->where('d.is_active', 1)
            ->where('d.starts_at', '<=', $now)
            ->where('d.ends_at', '>=', $now)
            ->where(function ($q) use ($row) {
                $q->where(function ($s) use ($row) {
                    $s->where('d.brand_id', $row->brand_id)->where('d.category_id', $row->category_id);
                })->orWhere(function ($s) use ($row) {
                    $s->where(fn ($a) => $a->where('d.brand_id', $row->brand_id)->whereNull('d.category_id'))
                        ->orWhere(fn ($a) => $a->where('d.category_id', $row->category_id)->whereNull('d.brand_id'));
                })->orWhereExists(function ($e) use ($row) {
                    $e->select(DB::raw(1))->from('discount_variations as dv')
                        ->whereColumn('dv.discount_id', 'd.id')
                        ->where('dv.variation_id', (int) $row->variation_id);
                });
            })
            ->when($hasSpg, function ($q) use ($spg) {
                $spg === null
                    ? $q->whereNull('d.spg')
                    : $q->where(fn ($s) => $s->whereNull('d.spg')->orWhere('d.spg', (string) $spg));
            })
            ->orderByDesc('d.priority')
            ->orderByDesc('d.created_at')
            ->first(['d.discount_type', 'd.discount_amount', 'd.ends_at']);
    }

    private function label($row): string
    {
        $label = (string) $row->product_name;
        if ($row->type === 'variable' && ! $row->is_dummy && trim((string) $row->variation_name) !== '' && $row->variation_name !== 'DUMMY') {
            $label .= ' - '.($row->variation_group_name ? $row->variation_group_name.' ' : '').$row->variation_name;
        }

        return $label;
    }
}
