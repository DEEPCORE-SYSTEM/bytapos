<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

/**
 * Consulta de stock en otras sucursales desde el POS (solo lectura).
 *
 * Los permisos "stock_view.*" son independientes de "location.*": permiten ver
 * cantidades de una sucursal, pero no operar ni vender en ella.
 */
class OtherLocationStockService
{
    public const SETTING = 'pos_show_other_locations_stock';
    public const PREFIX = 'stock_view.';
    public const ALL = 'stock_view.all';

    public function enabled(int $businessId): bool
    {
        return !empty(Business::find($businessId)?->common_settings[self::SETTING]);
    }

    /** Sucursales activas del negocio cuyo stock puede consultar el usuario. */
    public function viewableLocationIds(User $user, int $businessId): array
    {
        $query = BusinessLocation::where('business_id', $businessId)->where('is_active', 1);

        $permitted = $user->permitted_locations($businessId);
        $names = $user->getAllPermissions()->pluck('name');
        $all = $user->hasRole('Admin#'.$businessId) || $permitted === 'all' || $names->contains(self::ALL);

        if (!$all) {
            $ids = $names->filter(fn ($n) => str_starts_with($n, self::PREFIX) && ctype_digit(substr($n, strlen(self::PREFIX))))
                ->map(fn ($n) => (int) substr($n, strlen(self::PREFIX)))
                ->merge(array_map('intval', (array) $permitted))
                ->unique()->values()->all();
            $query->whereIn('id', $ids);
        }

        return $query->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * Agrega a cada resultado "other_locations_stock": [{location_id, name, qty}]
     * con las sucursales visibles (excepto la actual) que tienen stock > 0.
     */
    public function annotate(?User $user, int $businessId, $currentLocationId, $items): void
    {
        if (!$user || $items->isEmpty() || !$this->enabled($businessId)) {
            return;
        }

        $locationIds = array_values(array_diff($this->viewableLocationIds($user, $businessId), [(int) $currentLocationId]));
        $variationIds = $items->filter(fn ($i) => (int) ($i->enable_stock ?? 0) === 1)->pluck('variation_id')->filter()->unique()->values();

        $stock = collect();
        if (!empty($locationIds) && $variationIds->isNotEmpty()) {
            $stock = DB::table('variation_location_details as vld')
                ->join('business_locations as bl', 'bl.id', '=', 'vld.location_id')
                ->where('bl.business_id', $businessId)
                ->whereIn('vld.location_id', $locationIds)
                ->whereIn('vld.variation_id', $variationIds)
                ->where('vld.qty_available', '>', 0)
                ->orderBy('bl.name')
                ->get(['vld.variation_id', 'vld.location_id', 'bl.name', 'vld.qty_available'])
                ->groupBy('variation_id');
        }

        foreach ($items as $item) {
            $rows = (int) ($item->enable_stock ?? 0) === 1 ? $stock->get($item->variation_id, []) : [];
            $item->other_locations_stock = collect($rows)
                ->map(fn ($r) => ['location_id' => (int) $r->location_id, 'name' => $r->name, 'qty' => (float) $r->qty_available])
                ->values()->all();
        }
    }

    /** IDs de sucursal con permiso "solo ver stock" asignado directamente al usuario. */
    public function directGrants(User $user): array
    {
        $names = $user->getDirectPermissions()->pluck('name');

        return [
            'all' => $names->contains(self::ALL),
            'locations' => $names->filter(fn ($n) => $n !== self::ALL && str_starts_with($n, self::PREFIX))
                ->map(fn ($n) => (int) substr($n, strlen(self::PREFIX)))->values()->all(),
        ];
    }

    /**
     * Guarda los permisos "solo ver stock" desde el formulario de usuarios.
     * Si el formulario no trae la sección (otros flujos de alta), no cambia nada.
     */
    public function syncFromRequest(User $user, Request $request, int $businessId): void
    {
        if (!$request->has('stock_view_submitted')) {
            return;
        }

        $businessLocations = BusinessLocation::where('business_id', $businessId)->pluck('id')->map(fn ($id) => (int) $id)->all();

        $desired = [];
        if ($request->boolean('stock_view_all')) {
            $desired[] = self::ALL;
        } else {
            foreach ((array) $request->input('stock_view_locations', []) as $id) {
                if (in_array((int) $id, $businessLocations, true)) {
                    $desired[] = self::PREFIX.(int) $id;
                }
            }
        }

        $current = $user->getDirectPermissions()->pluck('name')
            ->filter(fn ($n) => str_starts_with($n, self::PREFIX))->values()->all();

        $revoke = array_values(array_diff($current, $desired));
        if (!empty($revoke)) {
            $user->revokePermissionTo($revoke);
        }

        $add = array_values(array_diff($desired, $current));
        foreach ($add as $name) {
            Permission::findOrCreate($name, 'web');
        }
        if (!empty($add)) {
            $user->givePermissionTo($add);
        }
    }
}
