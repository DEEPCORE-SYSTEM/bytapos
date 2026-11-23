<?php

namespace App\Utils;

use App\Models\Business;
use App\Models\Product;
use App\Models\Variation;
use App\Models\VariationLocationDetails;
use App\Models\VariationTemplate;
use App\Models\VariationValueTemplate;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class InstallUtil extends Util
{
    public function resetStockAdjustmentForAllBusiness()
    {
        try {
            DB::beginTransaction();

            $businesses = Business::all();

            foreach ($businesses as $business) {
                $stock_adjustments = DB::table('stock_adjustments')
                    ->where('business_id', $business->id)
                    ->get();

                if (! empty($stock_adjustments)) {
                    foreach ($stock_adjustments as $sa) {
                        $sa_lines = DB::table('stock_adjustment_lines')
                            ->where('stock_adjustment_id', $sa->id)
                            ->get();

                        if (! empty($sa_lines) && is_array($sa_lines)) {
                            foreach ($sa_lines as $line) {
                                $variation = Variation::where('id', $line->variation_id)
                                    ->where('product_id', $line->product_id)
                                    ->first();

                                if (! empty($variation)) {
                                    $variation_location_d = VariationLocationDetails::where('variation_id', $variation->id)
                                        ->where('product_id', $line->product_id)
                                        ->where('product_variation_id', $variation->product_variation_id)
                                        ->where('location_id', $sa->location_id)
                                        ->increment('qty_available', $line->quantity);
                                }
                            }
                        }
                    }
                }
            }
            DB::commit();
        } catch (QueryException $e) {
            abort(404);
        } catch (Exception $e) {
            DB::rollBack();
            exit($e->getMessage());
        }
    }

    public function getSystemInfo($key)
    {
        $system = DB::table('system')->where('key', $key)->first();

        if (! empty($system)) {
            return $system->value;
        } else {
            return null;
        }
    }

    public function setSystemInfo($key, $value)
    {
        DB::table('system')->where('key', $key)->update(['value' => $value]);
    }

    public function updateFrom13To20($db_version, $app_version)
    {
        if ($db_version == 1.3 && $app_version == 2.0) {
            DB::update('UPDATE `purchase_lines` set pp_without_discount=purchase_price');
        }

        return true;
    }

    public function createExistingProductsVariationsToTemplate()
    {
        try {
            DB::beginTransaction();

            $variable_products = Product::where('type', 'variable')
                ->with('product_variations', 'product_variations.variations')
                ->get();

            foreach ($variable_products as $product) {
                foreach ($product->product_variations as $product_variation) {
                    $variation_template = VariationTemplate::where('business_id', $product->business_id)
                        ->whereRaw('LOWER(name) = ?', [strtolower($product_variation->name)])
                        ->with(['values'])
                        ->first();

                    if (empty($variation_template)) {
                        $variation_template = VariationTemplate::create([
                            'business_id' => $product->business_id,
                            'name' => $product_variation->name,
                        ]);
                    }
                    $product_variation->variation_template_id = $variation_template->id;
                    $product_variation->save();

                    foreach ($product_variation->variations as $variation) {
                        $variation_value = $variation_template->values->filter(function ($item) use ($variation) {
                            return strtolower($variation->name) == strtolower($item->name);
                        })->first();

                        if (empty($variation_value)) {
                            $variation_value = VariationValueTemplate::create([
                                'name' => $variation->name,
                                'variation_template_id' => $variation_template->id,
                            ]);
                        }
                        $variation->variation_value_id = $variation_value->id;
                        $variation->save();
                    }
                }
            }
            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            exit($e->getMessage());
        }
    }
}
