<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceLayout extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'product_custom_fields' => 'array',
        'contact_custom_fields' => 'array',
        'location_custom_fields' => 'array',
        'common_settings' => 'array',
        'qr_code_fields' => 'array',
    ];

    public function locations()
    {
        return $this->hasMany(\App\Models\BusinessLocation::class);
    }

    public static function forDropdown($business_id)
    {
        $layouts = InvoiceLayout::where('business_id', $business_id)
            ->pluck('name', 'id');

        return $layouts;
    }
}
