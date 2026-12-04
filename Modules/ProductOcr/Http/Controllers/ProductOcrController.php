<?php
namespace Modules\ProductOcr\Http\Controllers;

use App\Models\Brands;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Models\Variation;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\ProductOcr\Services\LabelAnalyzer;
use RuntimeException;

class ProductOcrController extends Controller
{
    public function clean(Request $request, LabelAnalyzer $analyzer)
    {
        abort_unless($request->user()?->can('product.create') && ($request->user()->can('superadmin') || $request->user()->can('productocr.use')), 403);
        $validated = $request->validate(['image' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120', 'dimensions:max_width=6000,max_height=6000']]);
        try { return response()->json($analyzer->removeLabel($validated['image'])); }
        catch (RuntimeException $e) { return response()->json(['message' => $e->getMessage()], 422); }
    }

    public function analyze(Request $request, LabelAnalyzer $analyzer)
    {
        abort_unless($request->user()?->can('product.create') && ($request->user()->can('superadmin') || $request->user()->can('productocr.use')), 403);
        $validated = $request->validate([
            'image' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120', 'dimensions:max_width=6000,max_height=6000'],
            'barcode' => ['nullable', 'string', 'max:100'],
        ]);
        $businessId = (int) $request->session()->get('user.business_id');
        abort_unless($businessId > 0, 403);
        try { $data = $analyzer->analyze($validated['image'], $businessId); }
        catch (RuntimeException $e) { return response()->json(['message' => $e->getMessage()], 422); }
        $sku = trim((string) ($validated['barcode'] ?? $data['sku'] ?? ''));
        $existing = $sku === '' ? null : Product::where('business_id', $businessId)->where('sku', $sku)->first(['id', 'name', 'sku']);
        if (! $existing && $sku !== '') {
            $existing = Product::where('business_id', $businessId)
                ->whereHas('variations', fn ($query) => $query->where('sub_sku', $sku))
                ->first(['id', 'name', 'sku']);
        }

        return response()->json([
            'name' => trim((string) ($data['name'] ?? '')),
            'sku' => $sku,
            'price' => is_numeric($data['price'] ?? null) ? (string) $data['price'] : null,
            'brand_id' => $this->matchName(Brands::forDropdown($businessId), $data['brand'] ?? null),
            'unit_id' => $this->matchName(Unit::forDropdown($businessId, true), $data['unit'] ?? null),
            'category_id' => $this->matchName(Category::forDropdown($businessId, 'product'), $data['category'] ?? null),
            'unmatched' => array_filter(['brand' => $data['brand'] ?? null, 'unit' => $data['unit'] ?? null, 'category' => $data['category'] ?? null]),
            'existing' => $existing,
        ]);
    }

    private function matchName($options, ?string $name): ?string
    {
        $needle = mb_strtolower(trim((string) $name));
        if ($needle === '') return null;
        foreach ($options as $id => $label) {
            if (mb_strtolower(trim((string) $label)) === $needle) return (string) $id;
        }
        return null;
    }
}
