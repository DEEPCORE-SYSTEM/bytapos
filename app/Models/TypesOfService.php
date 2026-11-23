<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TypesOfService extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'location_price_group' => 'array',
    ];

    public static function forDropdown($business_id)
    {
        $types_of_service = TypesOfService::where('business_id', $business_id)
            ->pluck('name', 'id');

        return $types_of_service;
    }
}
