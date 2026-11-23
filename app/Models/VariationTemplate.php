<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VariationTemplate extends Model
{
    protected $guarded = ['id'];

    public function values()
    {
        return $this->hasMany(\App\Models\VariationValueTemplate::class);
    }
}
