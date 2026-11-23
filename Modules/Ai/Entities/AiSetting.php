<?php

namespace Modules\Ai\Entities;

use Illuminate\Database\Eloquent\Model;

class AiSetting extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'support_enabled' => 'boolean',
        'vision_enabled'  => 'boolean',
        'openai_api_key'  => 'encrypted',
    ];

    public function business()
    {
        return $this->belongsTo(\App\Models\Business::class, 'business_id');
    }

    public function scopeForBusiness($query, int $businessId)
    {
        return $query->where('business_id', $businessId);
    }
}
