<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductEquivalenceService
{
    public function enabled(int $businessId): bool
    {
        return !empty(Business::find($businessId)?->common_settings['enable_product_equivalences']);
    }

    public function members(int $businessId, int $productId)
    {
        Product::where('business_id', $businessId)->findOrFail($productId);
        $group = DB::table('product_equivalence_members as m')
            ->join('product_equivalence_groups as g', 'g.id', '=', 'm.group_id')
            ->where('g.business_id', $businessId)->where('m.product_id', $productId)->value('g.id');
        return Product::where('business_id', $businessId)
            ->when($group, fn ($q) => $q->whereIn('id', DB::table('product_equivalence_members')->where('group_id', $group)->select('product_id')),
                fn ($q) => $q->where('id', $productId))
            ->orderBy('name')->get(['id', 'name', 'sku', 'is_inactive', 'not_for_selling']);
    }

    public function annotateSearchResults(int $businessId, $results): void
    {
        if (!$this->enabled($businessId) || $results->isEmpty()) return;

        $groups = DB::table('product_equivalence_groups as g')
            ->join('product_equivalence_members as m', 'm.group_id', '=', 'g.id')
            ->join('products as p', 'p.id', '=', 'm.product_id')
            ->where('g.business_id', $businessId)->where('p.business_id', $businessId)
            ->select('g.id')->selectRaw('COUNT(*) as member_count')->groupBy('g.id');
        $memberships = DB::table('product_equivalence_members as m')
            ->joinSub($groups, 'groups', fn ($join) => $join->on('groups.id', '=', 'm.group_id'))
            ->whereIn('m.product_id', $results->pluck('product_id')->unique())
            ->get(['m.product_id', 'm.group_id', 'groups.member_count'])->keyBy('product_id');
        foreach ($results as $item) {
            $membership = $memberships->get($item->product_id);
            $item->equivalence_count = $membership ? max(0, (int) $membership->member_count - 1) : 0;
            $item->equivalence_group_id = $item->equivalence_count ? $membership->group_id : null;
        }
    }

    public function update(Product $product, array $targetIds = [], bool $detach = false): void
    {
        if (!$targetIds && !$detach) return;

        DB::transaction(function () use ($product, $targetIds, $detach) {
            // Serialize group merges within the tenant, including initially ungrouped products.
            $business = Business::whereKey($product->business_id)->lockForUpdate()->firstOrFail();
            if (empty($business->common_settings['enable_product_equivalences'])) {
                if ($targetIds || $detach) {
                    throw ValidationException::withMessages(['equivalence_targets' => 'Las equivalencias están desactivadas para esta empresa.']);
                }
                return;
            }
            if ($detach && $targetIds) {
                throw ValidationException::withMessages(['equivalence_targets' => 'Separe el producto o agregue equivalentes, no ambas acciones a la vez.']);
            }
            $ids = array_values(array_unique(array_map('intval', $targetIds)));
            if (in_array($product->id, $ids, true)) {
                throw ValidationException::withMessages(['equivalence_targets' => 'No puede agregar el mismo producto como equivalente.']);
            }
            if (Product::where('business_id', $business->id)->whereIn('id', $ids)->count() !== count($ids)) {
                throw ValidationException::withMessages(['equivalence_targets' => 'Todos los productos deben pertenecer a esta empresa.']);
            }
            if ($detach) {
                $group = DB::table('product_equivalence_members')->where('product_id', $product->id)->value('group_id');
                DB::table('product_equivalence_members')->where('product_id', $product->id)->delete();
                if ($group && DB::table('product_equivalence_members')->where('group_id', $group)->count() < 2) {
                    DB::table('product_equivalence_groups')->where('business_id', $business->id)->where('id', $group)->delete();
                }
                return;
            }
            if (!$ids) return;
            $ids[] = $product->id;
            $groups = DB::table('product_equivalence_members as m')
                ->join('product_equivalence_groups as g', 'g.id', '=', 'm.group_id')
                ->where('g.business_id', $business->id)->whereIn('m.product_id', $ids)->pluck('g.id')->unique()->sort()->values();
            $group = $groups->first() ?? DB::table('product_equivalence_groups')->insertGetId([
                'business_id' => $business->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('product_equivalence_members')->whereIn('group_id', $groups)->update(['group_id' => $group]);
            foreach ($ids as $id) {
                DB::table('product_equivalence_members')->updateOrInsert(['product_id' => $id], ['group_id' => $group]);
            }
            DB::table('product_equivalence_groups')->where('business_id', $business->id)->whereIn('id', $groups)->where('id', '!=', $group)->delete();
        });
    }
}
