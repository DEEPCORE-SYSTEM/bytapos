<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $guarded = ['id'];

    protected $appends = ['image_url'];

    protected $casts = [
        'sub_unit_ids' => 'array',
    ];

    public function getImageUrlAttribute()
    {
        if (! empty($this->image)) {
            if (filter_var($this->image, FILTER_VALIDATE_URL)) {
                return $this->image;
            }
            $image_url = asset('/uploads/img/'.rawurlencode($this->image));
        } else {
            $image_url = asset('/img/default.png');
        }

        return $image_url;
    }

    public function getImagePathAttribute()
    {
        if (! empty($this->image)) {
            $image_path = public_path('uploads').'/'.config('constants.product_img_path').'/'.$this->image;
        } else {
            $image_path = null;
        }

        return $image_path;
    }

    public function product_variations()
    {
        return $this->hasMany(\App\Models\ProductVariation::class);
    }

    public function brand()
    {
        return $this->belongsTo(\App\Models\Brands::class);
    }

    public function unit()
    {
        return $this->belongsTo(\App\Models\Unit::class);
    }

    public function category()
    {
        return $this->belongsTo(\App\Models\Category::class);
    }

    public function sub_category()
    {
        return $this->belongsTo(\App\Models\Category::class, 'sub_category_id', 'id');
    }

    public function product_tax()
    {
        return $this->belongsTo(\App\Models\TaxRate::class, 'tax', 'id');
    }

    public function variations()
    {
        return $this->hasMany(\App\Models\Variation::class);
    }

    public function modifier_products()
    {
        return $this->belongsToMany(\App\Models\Product::class, 'res_product_modifier_sets', 'modifier_set_id', 'product_id');
    }

    public function modifier_sets()
    {
        return $this->belongsToMany(\App\Models\Product::class, 'res_product_modifier_sets', 'product_id', 'modifier_set_id');
    }

    public function sell_lines()
    {
        return $this->hasMany(\App\Models\TransactionSellLine::class);
    }

    public function purchase_lines()
    {
        return $this->hasMany(\App\Models\PurchaseLine::class);
    }

    public function scopeActive($query)
    {
        return $query->where('products.is_inactive', 0);
    }

    public function scopeInactive($query)
    {
        return $query->where('products.is_inactive', 1);
    }

    public function scopeProductForSales($query)
    {
        return $query->where('not_for_selling', 0);
    }

    public function scopeProductNotForSales($query)
    {
        return $query->where('not_for_selling', 1);
    }

    public function product_locations()
    {
        return $this->belongsToMany(\App\Models\BusinessLocation::class, 'product_locations', 'product_id', 'location_id');
    }

    public function scopeForLocation($query, $location_id)
    {
        return $query->where(function ($q) use ($location_id) {
            $q->whereHas('product_locations', function ($query) use ($location_id) {
                $query->where('product_locations.location_id', $location_id);
            });
        });
    }

    public function warranty()
    {
        return $this->belongsTo(\App\Models\Warranty::class);
    }

    public function media()
    {
        return $this->morphMany(\App\Models\Media::class, 'model');
    }
}
