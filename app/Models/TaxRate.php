<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TaxRate extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    public static function forBusinessDropdown(
        $business_id,
        $prepend_none = true,
        $include_attributes = false,
        $exclude_for_tax_group = true
    ) {
        $all_taxes = TaxRate::where('business_id', $business_id);

        if ($exclude_for_tax_group) {
            $all_taxes->ExcludeForTaxGroup();
        }
        $result = $all_taxes->get();
        $tax_rates = $result->pluck('name', 'id');

        if ($prepend_none) {
            $tax_rates = $tax_rates->prepend(__('lang_v1.none'), '');
        }

        $tax_attributes = null;
        if ($include_attributes) {
            $tax_attributes = collect($result)->mapWithKeys(function ($item) {
                return [$item->id => ['data-rate' => $item->amount]];
            })->all();
        }

        $output = ['tax_rates' => $tax_rates, 'attributes' => $tax_attributes];

        return $output;
    }

    public static function forBusiness($business_id)
    {
        $tax_rates = TaxRate::where('business_id', $business_id)
            ->select(['id', 'name', 'amount'])
            ->get()
            ->toArray();

        return $tax_rates;
    }

    public function sub_taxes()
    {
        return $this->belongsToMany(\App\Models\TaxRate::class, 'group_sub_taxes', 'group_tax_id', 'tax_id');
    }

    public static function groupTaxes($business_id)
    {
        $tax_rates = TaxRate::where('business_id', $business_id)
            ->where('is_tax_group', 1)
            ->with(['sub_taxes'])
            ->get();

        return $tax_rates;
    }

    public function scopeExcludeForTaxGroup($query)
    {
        return $query->where('for_tax_group', 0);
    }
}
