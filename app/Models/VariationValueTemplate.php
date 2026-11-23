<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VariationValueTemplate extends Model
{
    protected $guarded = ['id'];

    public function variationTemplate()
    {
        return $this->belongsTo(\App\Models\VariationTemplate::class);
    }
}
