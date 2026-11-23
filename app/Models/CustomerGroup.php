<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerGroup extends Model
{
    protected $dates = ['deleted_at'];

    protected $guarded = ['id'];

    public static function forDropdown($business_id, $prepend_none = true, $prepend_all = false)
    {
        $all_cg = CustomerGroup::where('business_id', $business_id);
        $all_cg = $all_cg->pluck('name', 'id');

        if ($prepend_none) {
            $all_cg = $all_cg->prepend(__('lang_v1.none'), '');
        }

        if ($prepend_all) {
            $all_cg = $all_cg->prepend(__('report.all'), '');
        }

        return $all_cg;
    }
}
