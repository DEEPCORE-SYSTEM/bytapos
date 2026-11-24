<?php

namespace Modules\Repair\Http\Controllers;

use App\Models\Business;
use App\Models\BusinessLocation;
use App\Models\Product;
use App\Models\Unit;
use App\Utils\ProductUtil;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RepairQuickServiceController extends Controller
{
    public function store(Request $request, ProductUtil $productUtil)
    {
        abort_unless(auth()->user()->can('superadmin') || auth()->user()->can('repair.create'), 403);

        $businessId = (int) $request->session()->get('user.business_id');
        $data = $request->validate([
            'location_id' => ['required', Rule::exists('business_locations', 'id')->where('business_id', $businessId)],
        ]);
        $permittedLocations = BusinessLocation::forDropdown($businessId)->keys()->all();
        abort_unless(in_array((int) $data['location_id'], array_map('intval', $permittedLocations), true), 403);

        $variationId = DB::transaction(function () use ($businessId, $data, $productUtil) {
            // Serialize creation so two tills cannot provision the same service at once.
            Business::whereKey($businessId)->lockForUpdate()->firstOrFail();
            $service = Product::where('business_id', $businessId)
                ->where('is_repair_service', 1)
                ->where('repair_service_type', 'mano_obra_rapida')
                ->first();

            if (! $service) {
                $unit = Unit::where('business_id', $businessId)->whereNull('base_unit_id')->firstOrFail();
                $service = Product::create([
                    'business_id' => $businessId,
                    'created_by' => auth()->id(),
                    'name' => 'Servicio / mano de obra',
                    'sku' => ' ',
                    'type' => 'single',
                    'unit_id' => $unit->id,
                    'barcode_type' => 'C128',
                    'tax_type' => 'inclusive',
                    'enable_stock' => 0,
                    'not_for_selling' => 0,
                    'is_repair_service' => 1,
                    'repair_service_type' => 'mano_obra_rapida',
                ]);
                $service->sku = $productUtil->generateProductSku($service->id);
                $service->save();
                $productUtil->createSingleProductVariation($service, $service->sku, 0, 0, 0, 0, 0);
            }

            $service->product_locations()->syncWithoutDetaching([(int) $data['location_id']]);

            return $service->variations()->firstOrFail()->id;
        });

        return response()->json(['variation_id' => $variationId]);
    }
}
