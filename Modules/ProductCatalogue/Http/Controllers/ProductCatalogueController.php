<?php

namespace Modules\ProductCatalogue\Http\Controllers;

use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\Discount;
use App\Models\Product;
use App\Models\SellingPriceGroup;
use App\Utils\ModuleUtil;
use App\Utils\ProductUtil;
use Carbon\Carbon;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

class ProductCatalogueController extends Controller
{
    /**
     * All Utils instance.
     */
    protected $productUtil;

    protected $moduleUtil;

    /**
     * Constructor
     *
     * @param  ProductUtils  $product
     * @return void
     */
    public function __construct(ProductUtil $productUtil, ModuleUtil $moduleUtil)
    {
        $this->productUtil = $productUtil;
        $this->moduleUtil = $moduleUtil;
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index($business_id, $location_id)
    {
        $products = Product::where('business_id', $business_id)
            ->whereHas('product_locations', function ($q) use ($location_id) {
                $q->where('product_locations.location_id', $location_id);
            })
            ->ProductForSales()
            ->with(['variations', 'variations.product_variation', 'category'])
            ->get()
            ->groupBy('category_id');
        $business = Business::with(['currency'])->findOrFail($business_id);
        $business_location = BusinessLocation::where('business_id', $business_id)->findOrFail($location_id);

        $now = Carbon::now()->toDateTimeString();
        $discounts = Discount::where('business_id', $business_id)
            ->where('location_id', $location_id)
            ->where('is_active', 1)
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>=', $now)
            ->orderBy('priority', 'desc')
            ->get();

        $logo_url = $this->resolveBusinessLogo($business);

        return view('productcatalogue::catalogue.index')->with(compact('products', 'business', 'discounts', 'business_location', 'logo_url'));
    }

    /**
     * Resuelve la URL del logotipo del negocio con fallback en cascada.
     */
    private function resolveBusinessLogo($business): ?string
    {
        if (!empty($business->logo) && file_exists(public_path('uploads/business_logos/' . $business->logo))) {
            return asset('uploads/business_logos/' . rawurlencode($business->logo));
        }

        // Si el campo está vacío o no se encuentra el archivo exacto, buscar archivos existentes en uploads/business_logos/
        $existing_logos = glob(public_path('uploads/business_logos/*.*')) ?: [];
        $valid_logos = array_filter($existing_logos, function ($f) {
            $base = basename($f);
            return !in_array($base, ['index.html', '.htaccess']);
        });

        if (!empty($valid_logos)) {
            $found_logo = basename(reset($valid_logos));
            return asset('uploads/business_logos/' . rawurlencode($found_logo));
        }

        if (file_exists(public_path('uploads/logo.png'))) {
            return asset('uploads/logo.png');
        }

        if (file_exists(public_path('img/logo.png'))) {
            return asset('img/logo.png');
        }

        return null;
    }

    /**
     * Show the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function show($business_id, $id)
    {
        $product = Product::with(['brand', 'unit', 'category', 'sub_category', 'product_tax', 'variations', 'variations.product_variation', 'variations.group_prices', 'variations.media', 'product_locations', 'warranty'])->where('business_id', $business_id)
            ->findOrFail($id);

        $price_groups = SellingPriceGroup::where('business_id', $product->business_id)->active()->pluck('name', 'id');

        $allowed_group_prices = [];
        foreach ($price_groups as $key => $value) {
            $allowed_group_prices[$key] = $value;
        }

        $group_price_details = [];
        $discounts = [];
        foreach ($product->variations as $variation) {
            foreach ($variation->group_prices as $group_price) {
                $group_price_details[$variation->id][$group_price->price_group_id] = $group_price->price_inc_tax;
            }

            $discounts[$variation->id] = $this->productUtil->getProductDiscount($product, $product->business_id, request()->input('location_id'), false, false, $variation->id);
        }

        $combo_variations = [];
        if ($product->type == 'combo') {
            $combo_variations = $this->productUtil->__getComboProductDetails($product['variations'][0]->combo_variations, $product->business_id);
        }

        $location_id = request()->input('location_id');
        $business_location = !empty($location_id) 
            ? BusinessLocation::where('business_id', $business_id)->find($location_id) 
            : null;
        $business = Business::with(['currency'])->find($business_id);

        return view('productcatalogue::catalogue.show')->with(compact(
            'product',
            'allowed_group_prices',
            'group_price_details',
            'combo_variations',
            'discounts',
            'business',
            'business_location'
        ));
    }

    public function generateQr()
    {
        $business_id = request()->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || $this->moduleUtil->hasThePermissionInSubscription($business_id, 'productcatalogue_module'))) {
            abort(403, 'Unauthorized action.');
        }
        if (! (auth()->user()->can('superadmin') || auth()->user()->can('productcatalogue.generate_qr'))) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        $business_locations = BusinessLocation::forDropdown($business_id);
        $business = Business::findOrFail($business_id);
        $logo_url = $this->resolveBusinessLogo($business);

        return view('productcatalogue::catalogue.generate_qr')
            ->with(compact('business_locations', 'business', 'logo_url'));
    }
}
