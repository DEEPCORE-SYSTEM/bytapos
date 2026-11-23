<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceScheme extends Model
{
    protected $guarded = ['id'];

    public static function forDropdown($business_id)
    {
        $dropdown = InvoiceScheme::where('business_id', $business_id)
            ->pluck('name', 'id');

        return $dropdown;
    }

    public static function getDefault($business_id)
    {
        $default = InvoiceScheme::where('business_id', $business_id)
            ->where('is_default', 1)
            ->first();

        return $default;
    }
}
