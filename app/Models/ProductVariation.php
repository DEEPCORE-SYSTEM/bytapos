<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductVariation extends Model
{
    protected $guarded = ['id'];

    public function variations()
    {
        return $this->hasMany(\App\Models\Variation::class);
    }

    public function variation_template()
    {
        return $this->belongsTo(\App\Models\VariationTemplate::class);
    }
}
