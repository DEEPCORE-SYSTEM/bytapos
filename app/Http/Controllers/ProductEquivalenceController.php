<?php

namespace App\Http\Controllers;

use App\Models\BusinessLocation;
use App\Models\Product;
use App\Models\SellingPriceGroup;
use App\Models\User;
use App\Services\ProductEquivalenceService;
use App\Utils\ContactUtil;
use App\Utils\ProductUtil;
use Illuminate\Http\Request;

class ProductEquivalenceController extends Controller
{
    private function business(Request $request, ProductEquivalenceService $service): int
    {
        $id = (int) $request->session()->get('user.business_id');
        abort_unless($request->user()->business_id == $id, 403);
        abort_unless($request->user()->can('product.create') || $request->user()->can('product.update') ||
            $request->user()->can('sell.create') || $request->user()->can('sell.update'), 403);
        abort_unless($service->enabled($id), 403, 'Las equivalencias están desactivadas.');
        return $id;
    }

    public function search(Request $request, ProductEquivalenceService $service)
    {
        $businessId = $this->business($request, $service);
        $request->validate(['term' => 'nullable|string|max:100', 'page' => 'nullable|integer|min:1']);
        $term = trim($request->input('term', ''));
        $products = Product::where('business_id', $businessId)->where('type', '!=', 'modifier')
            ->where(function ($q) use ($term) {
                $q->where('name', 'like', '%'.$term.'%')->orWhere('sku', 'like', '%'.$term.'%');
            })->orderBy('name')->orderBy('id')->simplePaginate(20, ['id', 'name', 'sku']);
        return response()->json(['results' => collect($products->items())->map(fn ($p) => [
            'id' => $p->id, 'text' => $p->name.' · '.$p->sku,
        ]), 'pagination' => ['more' => $products->hasMorePages()]]);
    }

    public function show(Request $request, ProductEquivalenceService $service, int $product)
    {
        $businessId = $this->business($request, $service);
        return response()->json(['members' => $service->members($businessId, $product)]);
    }

    public function alternatives(Request $request, ProductEquivalenceService $service, ProductUtil $util, int $product)
    {
        $businessId = $this->business($request, $service);
        abort_unless($request->user()->can('sell.create') || $request->user()->can('sell.update'), 403);
        $request->validate(['location_id' => 'required|integer', 'price_group' => 'nullable|integer|min:0', 'customer_id' => 'nullable|integer']);
        $location = BusinessLocation::where('business_id', $businessId)->findOrFail($request->integer('location_id'));
        abort_unless(User::can_access_this_location($location->id, $businessId), 403);
        $priceGroup = $request->filled('price_group') ? $request->integer('price_group') : (int) $location->selling_price_group_id;
        $allowedGroups = SellingPriceGroup::forDropdown($businessId);
        abort_unless(array_key_exists($priceGroup, $allowedGroups), 403, 'No tiene permiso para este grupo de precios.');
        $members = $service->members($businessId, $product);
        $ids = $members->where('is_inactive', 0)->where('not_for_selling', 0)->pluck('id')->all();
        $items = $util->filterProduct($businessId, '', $location->id, 0, $priceGroup, [], [], false, 'like', $ids);
        $cg = app(ContactUtil::class)->getCustomerGroup($businessId, $request->input('customer_id'));
        $percent = !empty($cg) && $cg->price_calculation_type === 'percentage' ? (float) $cg->amount : 0;
        foreach ($items as $item) {
            $item->selling_price = !empty($item->variation_group_price)
                ? $item->variation_group_price : (float) $item->selling_price * (1 + $percent / 100);
            $item->qty_available = (float) ($item->qty_available ?? 0);
        }
        app(\App\Services\OtherLocationStockService::class)->annotate($request->user(), $businessId, $location->id, $items);
        return response()->json(['items' => $items, 'members' => $members, 'selected_product_id' => $product]);
    }
}
