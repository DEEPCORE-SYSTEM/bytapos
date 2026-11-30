<?php

namespace Modules\WhatsApp\Services;

use Illuminate\Support\Facades\DB;
use Modules\WhatsApp\Entities\WhatsAppConnection;

/**
 * Stock de la sucursal de la conexión, solo para el asistente IA y solo si el
 * permiso "stock" está activo. Devuelve por variante:
 *   ['managed' => bool, 'qty' => float, 'available' => bool]
 * Productos sin control de stock se consideran siempre disponibles.
 */
class StockAvailability
{
    /**
     * @param  list<int>  $variationIds
     * @return array<int, array{managed: bool, qty: float, available: bool}>
     */
    public function forVariations(WhatsAppConnection $connection, array $variationIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $variationIds)));
        if (empty($ids) || empty($connection->location_id)) {
            return [];
        }

        $rows = DB::table('variations as v')
            ->join('products as p', 'p.id', '=', 'v.product_id')
            ->leftJoin('variation_location_details as vld', function ($join) use ($connection) {
                $join->on('vld.variation_id', '=', 'v.id')
                    ->where('vld.location_id', '=', (int) $connection->location_id);
            })
            ->where('p.business_id', (int) $connection->business_id)
            ->whereIn('v.id', $ids)
            ->groupBy('v.id', 'p.enable_stock')
            ->get(['v.id', 'p.enable_stock', DB::raw('COALESCE(SUM(vld.qty_available), 0) as qty')]);

        $result = [];
        foreach ($rows as $row) {
            $managed = (bool) $row->enable_stock;
            $qty = max(0.0, (float) $row->qty);
            $result[(int) $row->id] = [
                'managed' => $managed,
                'qty' => $qty,
                'available' => ! $managed || $qty > 0,
            ];
        }

        return $result;
    }
}
